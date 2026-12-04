<?php

namespace Tests\Feature;

use App\Actions\Loans\CheckinLoanItems;
use App\Actions\Loans\CheckoutLoan;
use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Enums\UnitCondition;
use App\Enums\UnitStatus;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\AssetKitItem;
use App\Models\AssetUnit;
use App\Models\Borrower;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PreReleaseAuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useTempLockPath(true);
        Storage::fake('local');
        $this->seed();
    }

    public function test_kit_with_pinned_serialized_unit_rejects_checkout_when_pinned_unit_unavailable(): void
    {
        $operator = $this->createUserWithRole(UserRole::Operator);
        $category = Category::query()->create(['name' => 'Camera Kits', 'slug' => 'camera-kits']);

        $camera = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Serialized->value,
            'sku' => 'CAM-PIN-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Cinema Body',
            'slug' => 'cinema-body',
            'total_quantity' => 2,
            'available_quantity' => 2,
        ]);

        $unitPinned = AssetUnit::query()->create([
            'asset_id' => $camera->id,
            'unit_code' => 'UNT-PIN-A',
            'qr_token' => fake()->uuid(),
            'condition' => UnitCondition::Good->value,
            'status' => UnitStatus::Maintenance->value,
        ]);

        AssetUnit::query()->create([
            'asset_id' => $camera->id,
            'unit_code' => 'UNT-PIN-B',
            'qr_token' => fake()->uuid(),
            'condition' => UnitCondition::Good->value,
            'status' => UnitStatus::Available->value,
        ]);

        $kit = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Kit->value,
            'sku' => 'KIT-PIN-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Pinned Cinema Kit',
            'slug' => 'pinned-cinema-kit',
            'total_quantity' => 1,
            'available_quantity' => 0,
        ]);

        AssetKitItem::query()->create([
            'kit_asset_id' => $kit->id,
            'component_asset_id' => $camera->id,
            'component_unit_id' => $unitPinned->id,
            'quantity' => 1,
        ]);

        $borrower = Borrower::query()->create([
            'member_code' => 'MBR-REG-01',
            'name' => 'Reggie Pin',
            'phone' => '628177777777',
        ]);

        // Even though UNT-PIN-B is available, the kit specifically pins UNT-PIN-A (which is in maintenance)
        $this->expectException(ValidationException::class);

        app(CheckoutLoan::class)->execute([
            'borrower_id' => $borrower->id,
            'due_at' => now()->addDays(2)->toDateTimeString(),
            'items' => [[
                'asset_id' => $kit->id,
                'quantity' => 1,
                'condition_out' => UnitCondition::Good->value,
            ]],
        ], $operator);
    }

    public function test_bulk_lost_checkin_permanently_decrements_total_quantity_without_phantom_recovery(): void
    {
        $operator = $this->createUserWithRole(UserRole::Operator);
        $category = Category::query()->create(['name' => 'Cables', 'slug' => 'cables']);

        $cable = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'CBL-LOST-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Power Cord',
            'slug' => 'power-cord',
            'total_quantity' => 5,
            'available_quantity' => 5,
        ]);

        $borrower = Borrower::query()->create([
            'member_code' => 'MBR-REG-02',
            'name' => 'Budi Santoso',
            'phone' => '628188888888',
        ]);

        $loan = app(CheckoutLoan::class)->execute([
            'borrower_id' => $borrower->id,
            'due_at' => now()->addDays(2)->toDateTimeString(),
            'items' => [[
                'asset_id' => $cable->id,
                'quantity' => 2,
                'condition_out' => UnitCondition::Good->value,
            ]],
        ], $operator);

        $this->assertSame(5, $cable->fresh()->total_quantity);
        $this->assertSame(3, $cable->fresh()->available_quantity);

        $loanItem = $loan->items->firstOrFail();

        app(CheckinLoanItems::class)->execute($loan, [[
            'loan_item_id' => $loanItem->id,
            'quantity_returned' => 2,
            'condition_in' => UnitCondition::Lost->value,
            'notes' => '2 cords lost during field event',
        ]], $operator);

        $this->assertSame(3, $cable->fresh()->total_quantity);
        $this->assertSame(3, $cable->fresh()->available_quantity);
        $this->assertDatabaseHas('incident_reports', [
            'loan_item_id' => $loanItem->id,
            'asset_id' => $cable->id,
            'severity' => 'lost',
        ]);
    }

    public function test_private_and_archived_assets_cannot_be_probed_via_availability_api_or_member_portal(): void
    {
        $member = $this->createUserWithRole(UserRole::Member);
        $operator = $this->createUserWithRole(UserRole::Operator);
        $category = Category::query()->create(['name' => 'Internal', 'slug' => 'internal']);

        $privateAsset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'INT-PRIV-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Vault Key',
            'slug' => 'vault-key',
            'is_public' => false,
            'status' => AssetStatus::Active->value,
            'total_quantity' => 2,
            'available_quantity' => 2,
        ]);

        $publicAsset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Serialized->value,
            'sku' => 'PUB-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Public Projector',
            'slug' => 'public-projector',
            'is_public' => true,
            'status' => AssetStatus::Active->value,
            'total_quantity' => 1,
            'available_quantity' => 1,
        ]);

        $otherAsset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Serialized->value,
            'sku' => 'PUB-02',
            'qr_token' => fake()->uuid(),
            'name' => 'Other Projector',
            'slug' => 'other-projector',
            'is_public' => true,
            'status' => AssetStatus::Active->value,
            'total_quantity' => 1,
            'available_quantity' => 1,
        ]);

        $otherUnit = AssetUnit::query()->create([
            'asset_id' => $otherAsset->id,
            'unit_code' => 'UNT-OTH-01',
            'qr_token' => fake()->uuid(),
            'condition' => UnitCondition::Good->value,
            'status' => UnitStatus::Available->value,
        ]);

        $this->getJson("/api/catalog/{$privateAsset->id}/availability")->assertNotFound();
        $this->actingAs($member)->getJson("/api/catalog/{$privateAsset->id}/availability")->assertNotFound();
        $this->actingAs($operator)->getJson("/api/catalog/{$privateAsset->id}/availability")->assertOk();

        // Mismatched unit_id on another asset returns 404
        $this->getJson("/api/catalog/{$publicAsset->id}/availability?unit_id={$otherUnit->id}")->assertNotFound();

        // Member cannot reserve or waitlist a private asset
        $this->actingAs($member)->post('/member/reservations', [
            'start_at' => now()->addDay()->toDateTimeString(),
            'end_at' => now()->addDays(2)->toDateTimeString(),
            'items' => [['asset_id' => $privateAsset->id, 'quantity' => 1]],
        ])->assertSessionHasErrors('items');

        $this->actingAs($member)->post('/member/waitlists', [
            'asset_id' => $privateAsset->id,
        ])->assertSessionHasErrors('items');
    }

    public function test_auditor_is_strictly_read_only_across_all_modules_and_locales_have_key_parity(): void
    {
        $auditor = $this->createUserWithRole(UserRole::Auditor);
        $operator = $this->createUserWithRole(UserRole::Operator);
        $category = Category::query()->create(['name' => 'Audit Cat', 'slug' => 'audit-cat']);

        $asset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'AUD-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Audit Item',
            'slug' => 'audit-item',
            'total_quantity' => 3,
            'available_quantity' => 3,
        ]);

        $borrower = Borrower::query()->create([
            'member_code' => 'MBR-AUD-01',
            'name' => 'Audit Borrower',
            'phone' => '628199999999',
        ]);

        // Auditor cannot call any mutating endpoint across modules
        $this->actingAs($auditor)->post('/admin/categories', ['name' => 'X'])->assertForbidden();
        $this->actingAs($auditor)->post('/admin/assets', ['name' => 'X', 'sku' => 'X', 'category_id' => $category->id, 'asset_type' => 'bulk'])->assertForbidden();
        $this->actingAs($auditor)->post('/admin/borrowers', ['name' => 'X', 'phone' => '0812'])->assertForbidden();
        $this->actingAs($auditor)->post('/admin/loans', ['borrower_id' => $borrower->id, 'due_at' => now()->addDay()->toDateTimeString(), 'items' => [['asset_id' => $asset->id, 'quantity' => 1, 'condition_out' => 'good']]])->assertForbidden();
        $this->actingAs($auditor)->get("/api/operator/scan/{$asset->sku}")->assertForbidden();
        $this->actingAs($auditor)->post('/admin/policies', ['max_active_items' => 2, 'max_loan_days' => 2, 'max_renewals' => 0, 'grace_period_days' => 1])->assertForbidden();
        $this->actingAs($auditor)->patch('/admin/settings/features', ['features' => []])->assertForbidden();
        $this->actingAs($auditor)->post('/admin/users', ['name' => 'X', 'email' => 'x@example.org', 'password' => 'Secret123!', 'role' => UserRole::Member->value])->assertForbidden();
        $this->actingAs($auditor)->get('/admin/backups/download')->assertForbidden();
        $this->assertNotNull($operator);

        // Localization parity check between lang/id and lang/en
        $idFiles = glob(lang_path('id/*.php')) ?: [];
        $enFiles = glob(lang_path('en/*.php')) ?: [];

        $this->assertSame(
            array_map('basename', $idFiles),
            array_map('basename', $enFiles),
        );

        foreach ($idFiles as $idFile) {
            $name = basename($idFile);
            $idKeys = array_keys(Arr::dot(require $idFile));
            $enKeys = array_keys(Arr::dot(require lang_path("en/{$name}")));

            $this->assertSame([], array_diff($idKeys, $enKeys), "Missing EN keys in {$name}");
            $this->assertSame([], array_diff($enKeys, $idKeys), "Missing ID keys in {$name}");
        }
    }
}
