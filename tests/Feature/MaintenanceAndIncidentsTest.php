<?php

namespace Tests\Feature;

use App\Actions\Loans\CheckinLoanItems;
use App\Actions\Loans\CheckoutLoan;
use App\Actions\Maintenance\CompleteMaintenance;
use App\Actions\Maintenance\ReportIncident;
use App\Actions\Maintenance\ResolveIncident;
use App\Actions\Maintenance\StartMaintenance;
use App\Actions\Reservations\CreateReservation;
use App\Enums\AssetType;
use App\Enums\IncidentResolution;
use App\Enums\IncidentSeverity;
use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use App\Enums\UnitCondition;
use App\Enums\UnitStatus;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\AssetUnit;
use App\Models\Borrower;
use App\Models\Category;
use App\Models\IncidentReport;
use App\Services\AvailabilityService;
use App\Services\FeatureToggleService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MaintenanceAndIncidentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useTempLockPath(true);
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_serialized_and_bulk_maintenance_blocks_checkout_and_reservation_until_completed(): void
    {
        $operator = $this->createUserWithRole(UserRole::Operator);
        $category = Category::query()->create(['name' => 'Audio', 'slug' => 'audio']);

        $micAsset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Serialized->value,
            'sku' => 'MIC-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Wireless Mic',
            'slug' => 'wireless-mic',
            'total_quantity' => 1,
            'available_quantity' => 1,
        ]);

        $micUnit = AssetUnit::query()->create([
            'asset_id' => $micAsset->id,
            'unit_code' => 'UNT-MIC-01',
            'qr_token' => fake()->uuid(),
            'condition' => UnitCondition::Good->value,
            'status' => UnitStatus::Available->value,
        ]);

        $cableAsset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'CBL-01',
            'qr_token' => fake()->uuid(),
            'name' => 'XLR Cable',
            'slug' => 'xlr-cable',
            'total_quantity' => 5,
            'available_quantity' => 5,
        ]);

        $borrower = Borrower::query()->create([
            'member_code' => 'MBR-M01',
            'name' => 'Andi Pratama',
            'phone' => '628111111111',
            'email' => 'andi@example.org',
        ]);

        // Put serialized unit and 2 of 5 bulk cables into immediate maintenance
        $unitMaint = app(StartMaintenance::class)->execute([
            'asset_id' => $micAsset->id,
            'asset_unit_id' => $micUnit->id,
            'type' => MaintenanceType::Corrective->value,
            'description' => 'Battery compartment repair',
            'vendor_name' => 'Toko Servis',
            'cost' => 150000,
            'start_immediately' => true,
        ], $operator);

        $bulkMaint = app(StartMaintenance::class)->execute([
            'asset_id' => $cableAsset->id,
            'quantity' => 2,
            'type' => MaintenanceType::Inspection->value,
            'description' => 'Solder check on 2 cables',
            'start_immediately' => true,
        ], $operator);

        $this->assertEquals(UnitStatus::Maintenance, $micUnit->fresh()->status);
        $this->assertSame(0, $micAsset->fresh()->available_quantity);
        $this->assertSame(3, $cableAsset->fresh()->available_quantity);

        // Checkout of maintained serialized unit must fail
        $this->expectException(ValidationException::class);
        try {
            app(CheckoutLoan::class)->execute([
                'borrower_id' => $borrower->id,
                'due_at' => now()->addDays(2)->toDateTimeString(),
                'items' => [[
                    'asset_id' => $micAsset->id,
                    'asset_unit_id' => $micUnit->id,
                    'quantity' => 1,
                    'condition_out' => UnitCondition::Good->value,
                ]],
            ], $operator);
        } finally {
            // Advance reservation of maintained serialized unit must also fail
            $resFailed = false;
            try {
                app(CreateReservation::class)->execute([
                    'borrower_id' => $borrower->id,
                    'start_at' => now()->addHour()->toDateTimeString(),
                    'end_at' => now()->addDays(2)->toDateTimeString(),
                    'items' => [[
                        'asset_id' => $micAsset->id,
                        'asset_unit_id' => $micUnit->id,
                        'quantity' => 1,
                    ]],
                ]);
            } catch (ValidationException) {
                $resFailed = true;
            }
            $this->assertTrue($resFailed, 'Reservation must fail while unit is in maintenance.');

            // Bulk availability drops from 5 -> 3 (requesting 4 must fail)
            $this->assertSame(3, app(AvailabilityService::class)->availableBulkQuantity($cableAsset->fresh(), now(), now()->addDay()));

            // Complete both maintenances and confirm availability restores
            app(CompleteMaintenance::class)->execute($unitMaint, [
                'unit_condition' => UnitCondition::Good->value,
            ]);
            app(CompleteMaintenance::class)->execute($bulkMaint);

            $this->assertEquals(MaintenanceStatus::Completed, $unitMaint->fresh()->status);
            $this->assertEquals(UnitStatus::Available, $micUnit->fresh()->status);
            $this->assertSame(1, $micAsset->fresh()->available_quantity);
            $this->assertSame(5, $cableAsset->fresh()->available_quantity);

            $loan = app(CheckoutLoan::class)->execute([
                'borrower_id' => $borrower->id,
                'due_at' => now()->addDays(2)->toDateTimeString(),
                'items' => [[
                    'asset_id' => $micAsset->id,
                    'asset_unit_id' => $micUnit->id,
                    'quantity' => 1,
                    'condition_out' => UnitCondition::Good->value,
                ]],
            ], $operator);
            $this->assertSame(1, $loan->items()->count());
        }
    }

    public function test_checkin_with_damaged_condition_auto_reports_incident_and_resolve_restores_unit(): void
    {
        $operator = $this->createUserWithRole(UserRole::Operator);
        $category = Category::query()->create(['name' => 'Camera', 'slug' => 'camera']);

        $camAsset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Serialized->value,
            'sku' => 'CAM-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Mirrorless Camera',
            'slug' => 'mirrorless-camera',
            'total_quantity' => 1,
            'available_quantity' => 1,
        ]);

        $camUnit = AssetUnit::query()->create([
            'asset_id' => $camAsset->id,
            'unit_code' => 'UNT-CAM-01',
            'qr_token' => fake()->uuid(),
            'condition' => UnitCondition::Good->value,
            'status' => UnitStatus::Available->value,
        ]);

        $borrower = Borrower::query()->create([
            'member_code' => 'MBR-M02',
            'name' => 'Siti Aminah',
            'phone' => '628122222222',
        ]);

        $loan = app(CheckoutLoan::class)->execute([
            'borrower_id' => $borrower->id,
            'due_at' => now()->addDays(2)->toDateTimeString(),
            'items' => [[
                'asset_id' => $camAsset->id,
                'asset_unit_id' => $camUnit->id,
                'quantity' => 1,
                'condition_out' => UnitCondition::Good->value,
            ]],
        ], $operator);

        $loanItem = $loan->items->firstOrFail();

        app(CheckinLoanItems::class)->execute($loan, [
            [
                'loan_item_id' => $loanItem->id,
                'quantity_returned' => 1,
                'condition_in' => UnitCondition::Damaged->value,
                'notes' => 'Lens shutter jammed on return',
            ],
        ], $operator);

        $incident = IncidentReport::query()->where('loan_item_id', $loanItem->id)->first();
        $this->assertNotNull($incident);
        $this->assertEquals(IncidentSeverity::MajorDamage, $incident->severity);
        $this->assertEquals(IncidentResolution::Open, $incident->resolution);
        $this->assertEquals(UnitStatus::Maintenance, $camUnit->fresh()->status);

        app(ResolveIncident::class)->execute($incident, IncidentResolution::Repaired, 'Replaced shutter assembly');

        $this->assertEquals(IncidentResolution::Repaired, $incident->fresh()->resolution);
        $this->assertEquals(UnitStatus::Available, $camUnit->fresh()->status);
        $this->assertEquals(UnitCondition::Good, $camUnit->fresh()->condition);

        // Standalone lost incident retires the unit on write-off
        $lostIncident = app(ReportIncident::class)->execute([
            'asset_id' => $camAsset->id,
            'asset_unit_id' => $camUnit->id,
            'severity' => IncidentSeverity::Lost->value,
            'description' => 'Lost in field audit',
        ], $operator);

        $this->assertEquals(UnitStatus::Retired, $camUnit->fresh()->status);
        app(ResolveIncident::class)->execute($lostIncident, IncidentResolution::WrittenOff, 'Confirmed lost');
        $this->assertEquals(IncidentResolution::WrittenOff, $lostIncident->fresh()->resolution);
        $this->assertSame(0, $camAsset->fresh()->available_quantity);
    }

    public function test_auditor_read_only_and_maintenance_feature_toggle(): void
    {
        $auditor = $this->createUserWithRole(UserRole::Auditor);
        $operator = $this->createUserWithRole(UserRole::Operator);
        $category = Category::query()->create(['name' => 'Tools', 'slug' => 'tools']);

        $asset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'TL-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Wrench Set',
            'slug' => 'wrench-set',
            'total_quantity' => 4,
            'available_quantity' => 4,
        ]);

        $this->actingAs($auditor)->get('/admin/maintenance')->assertOk();

        $this->actingAs($auditor)->post('/admin/maintenance', [
            'asset_id' => $asset->id,
            'quantity' => 1,
            'type' => MaintenanceType::Preventive->value,
            'description' => 'Oil check',
        ])->assertForbidden();

        $this->actingAs($auditor)->post('/admin/incidents', [
            'asset_id' => $asset->id,
            'severity' => IncidentSeverity::MinorDamage->value,
            'description' => 'Rust spot',
        ])->assertForbidden();

        app(FeatureToggleService::class)->set('maintenance', false);

        $this->actingAs($operator)->get('/admin/maintenance')->assertNotFound();
    }
}
