<?php

namespace Tests\Feature;

use App\Enums\AssetType;
use App\Enums\LoanStatus;
use App\Enums\ReservationStatus;
use App\Enums\SettingGroup;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\AssetKitItem;
use App\Models\AssetUnit;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\Setting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReservationEngineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useTempLockPath(true);
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_overlapping_reservations_rejected_for_serialized_kit_and_bulk_exhaustion(): void
    {
        $member1 = $this->createUserWithRole(UserRole::Member);
        $member2 = $this->createUserWithRole(UserRole::Member);
        $category = Category::query()->create(['name' => 'Peralatan', 'slug' => 'peralatan']);

        // 1. Serialized unit
        $camera = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Serialized->value,
            'sku' => 'CAM-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Kamera',
            'slug' => 'kamera',
            'total_quantity' => 1,
            'available_quantity' => 1,
        ]);
        $camUnit = AssetUnit::query()->create([
            'asset_id' => $camera->id,
            'unit_code' => 'CAM-01-001',
            'qr_token' => fake()->uuid(),
        ]);

        $start1 = now()->addDays(2)->format('Y-m-d H:i:s');
        $end1 = now()->addDays(5)->format('Y-m-d H:i:s');

        $this->actingAs($member1)->post('/member/reservations', [
            'start_at' => $start1,
            'end_at' => $end1,
            'items' => [
                ['asset_id' => $camera->id, 'asset_unit_id' => $camUnit->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        // Overlapping window fails
        $this->actingAs($member2)->post('/member/reservations', [
            'start_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'end_at' => now()->addDays(6)->format('Y-m-d H:i:s'),
            'items' => [
                ['asset_id' => $camera->id, 'asset_unit_id' => $camUnit->id, 'quantity' => 1],
            ],
        ])->assertSessionHasErrors('items');

        // Non-overlapping future window succeeds
        $this->actingAs($member2)->post('/member/reservations', [
            'start_at' => now()->addDays(6)->format('Y-m-d H:i:s'),
            'end_at' => now()->addDays(8)->format('Y-m-d H:i:s'),
            'items' => [
                ['asset_id' => $camera->id, 'asset_unit_id' => $camUnit->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        // 2. Bulk capacity exhaustion
        $chairs = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'CHR-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Kursi Lipat',
            'slug' => 'kursi-lipat',
            'total_quantity' => 5,
            'available_quantity' => 5,
        ]);

        $this->actingAs($member1)->post('/member/reservations', [
            'start_at' => $start1,
            'end_at' => $end1,
            'items' => [
                ['asset_id' => $chairs->id, 'quantity' => 3],
            ],
        ])->assertRedirect();

        // Overlapping request for 3 exceeds remaining 2 -> rejected
        $this->actingAs($member2)->post('/member/reservations', [
            'start_at' => $start1,
            'end_at' => $end1,
            'items' => [
                ['asset_id' => $chairs->id, 'quantity' => 3],
            ],
        ])->assertSessionHasErrors('items');

        // Overlapping request for 2 succeeds
        $this->actingAs($member2)->post('/member/reservations', [
            'start_at' => $start1,
            'end_at' => $end1,
            'items' => [
                ['asset_id' => $chairs->id, 'quantity' => 2],
            ],
        ])->assertRedirect();

        // 3. Kit reservation blocks child unit overlap
        $mic = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Serialized->value,
            'sku' => 'MIC-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Mikrofon',
            'slug' => 'mikrofon',
            'total_quantity' => 1,
            'available_quantity' => 1,
        ]);
        $micUnit = AssetUnit::query()->create([
            'asset_id' => $mic->id,
            'unit_code' => 'MIC-01-001',
            'qr_token' => fake()->uuid(),
        ]);
        $kit = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Kit->value,
            'sku' => 'KIT-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Paket Mic',
            'slug' => 'paket-mic',
            'total_quantity' => 1,
            'available_quantity' => 1,
        ]);
        AssetKitItem::query()->create([
            'kit_asset_id' => $kit->id,
            'component_asset_id' => $mic->id,
            'component_unit_id' => $micUnit->id,
            'quantity' => 1,
        ]);

        $this->actingAs($member1)->post('/member/reservations', [
            'start_at' => $start1,
            'end_at' => $end1,
            'items' => [
                ['asset_id' => $kit->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        // Direct booking of child micUnit overlaps kit booking -> rejected
        $this->actingAs($member2)->post('/member/reservations', [
            'start_at' => $start1,
            'end_at' => $end1,
            'items' => [
                ['asset_id' => $mic->id, 'asset_unit_id' => $micUnit->id, 'quantity' => 1],
            ],
        ])->assertSessionHasErrors('items');

        // Availability calendar API returns data
        $this->actingAs($member1)
            ->getJson("/api/catalog/{$chairs->id}/availability?month=".now()->addDays(2)->format('Y-m'))
            ->assertOk()
            ->assertJsonStructure(['asset_id', 'asset_type', 'total_quantity', 'days']);
    }

    public function test_approval_cascade_and_convert_to_loan_without_double_counting_stock(): void
    {
        $member = $this->createUserWithRole(UserRole::Member);
        $operator = $this->createUserWithRole(UserRole::Operator);

        Setting::query()->updateOrCreate(
            ['key' => 'org.default_requires_approval'],
            ['group' => SettingGroup::Organization->value, 'value' => false],
        );

        $catNoApproval = Category::query()->create(['name' => 'Bebas', 'slug' => 'bebas', 'requires_approval' => null]);
        $catNeedApproval = Category::query()->create(['name' => 'Khusus', 'slug' => 'khusus', 'requires_approval' => true]);

        $autoAsset = Asset::query()->create([
            'category_id' => $catNoApproval->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'AUTO-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Aset Otomatis',
            'slug' => 'aset-otomatis',
            'requires_approval' => null,
            'total_quantity' => 2,
            'available_quantity' => 2,
        ]);

        $catPendingAsset = Asset::query()->create([
            'category_id' => $catNeedApproval->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'PND-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Aset Pending Kategori',
            'slug' => 'aset-pending-kategori',
            'requires_approval' => null,
            'total_quantity' => 2,
            'available_quantity' => 2,
        ]);

        $overrideAutoAsset = Asset::query()->create([
            'category_id' => $catNeedApproval->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'OVR-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Aset Override Otomatis',
            'slug' => 'aset-override-otomatis',
            'requires_approval' => false,
            'total_quantity' => 2,
            'available_quantity' => 2,
        ]);

        $start = now()->addDay()->format('Y-m-d H:i:s');
        $end = now()->addDays(4)->format('Y-m-d H:i:s');

        // 1. Global false -> auto approved
        $this->actingAs($member)->post('/member/reservations', [
            'start_at' => $start,
            'end_at' => $end,
            'items' => [['asset_id' => $autoAsset->id, 'quantity' => 1]],
        ])->assertRedirect();
        $this->assertSame(ReservationStatus::Approved, Reservation::query()->latest('id')->first()->status);

        // 2. Category true -> pending
        $this->actingAs($member)->post('/member/reservations', [
            'start_at' => $start,
            'end_at' => $end,
            'items' => [['asset_id' => $catPendingAsset->id, 'quantity' => 2]],
        ])->assertRedirect();
        $pendingReservation = Reservation::query()->latest('id')->first();
        $this->assertSame(ReservationStatus::Pending, $pendingReservation->status);

        // 3. Asset false overrides Category true -> auto approved
        $this->actingAs($member)->post('/member/reservations', [
            'start_at' => $start,
            'end_at' => $end,
            'items' => [['asset_id' => $overrideAutoAsset->id, 'quantity' => 1]],
        ])->assertRedirect();
        $this->assertSame(ReservationStatus::Approved, Reservation::query()->latest('id')->first()->status);

        // Operator approves pendingReservation (2 of 2 units)
        $this->actingAs($operator)
            ->post("/admin/reservations/{$pendingReservation->id}/approve")
            ->assertRedirect();
        $this->assertSame(ReservationStatus::Approved, $pendingReservation->fresh()->status);

        // Operator converts approved reservation (all 2 units) into a live Loan without double counting!
        $this->actingAs($operator)
            ->post("/admin/reservations/{$pendingReservation->id}/convert", [
                'borrower_id' => $pendingReservation->borrower_id,
                'due_at' => $end,
                'items' => [
                    [
                        'asset_id' => $catPendingAsset->id,
                        'quantity' => 2,
                        'condition_out' => 'good',
                    ],
                ],
            ])
            ->assertRedirect();

        $pendingReservation->refresh();
        $this->assertSame(ReservationStatus::Converted, $pendingReservation->status);

        $loan = Loan::query()->where('reservation_id', $pendingReservation->id)->first();
        $this->assertNotNull($loan);
        $this->assertSame(LoanStatus::Active, $loan->status);
        $this->assertSame(0, $catPendingAsset->fresh()->available_quantity);
    }
}
