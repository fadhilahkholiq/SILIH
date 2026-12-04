<?php

namespace Tests\Feature;

use App\Enums\AssetType;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\AssetUnit;
use App\Models\Category;
use App\Services\FeatureToggleService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicCatalogAndQrTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useTempLockPath(true);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_catalog_filters_and_respects_feature_toggle(): void
    {
        $category = Category::query()->create(['name' => 'Alat Kesehatan', 'slug' => 'alkes']);

        Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'PUB-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Kursi Roda Publik',
            'slug' => 'kursi-roda-publik',
            'is_public' => true,
            'total_quantity' => 3,
            'available_quantity' => 3,
        ]);

        Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'PRV-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Brankas Internal',
            'slug' => 'brankas-internal',
            'is_public' => false,
            'total_quantity' => 1,
            'available_quantity' => 1,
        ]);

        $this->get('/catalog')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Catalog')
                ->has('assets.data', 1)
                ->where('assets.data.0.sku', 'PUB-01')
            );

        app(FeatureToggleService::class)->set('public_catalog', false);
        $this->get('/catalog')->assertNotFound();
    }

    public function test_qr_item_route_resolves_asset_and_unit_tokens_with_role_aware_actions(): void
    {
        $category = Category::query()->create(['name' => 'Multimedia', 'slug' => 'multimedia']);

        $asset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Serialized->value,
            'sku' => 'CAM-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Kamera DSLR',
            'slug' => 'kamera-dslr',
            'usage_guide' => 'Gunakan tali leher saat memotret.',
            'is_public' => true,
            'total_quantity' => 1,
            'available_quantity' => 1,
        ]);

        $unit = AssetUnit::query()->create([
            'asset_id' => $asset->id,
            'unit_code' => 'CAM-01-001',
            'qr_token' => fake()->uuid(),
        ]);

        // Guest sees public asset & unit QR without checkout action
        $this->get("/item/{$asset->qr_token}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/ItemDetail')
                ->where('asset.sku', 'CAM-01')
                ->where('canProcessLoan', false)
            );

        $this->get("/item/{$unit->qr_token}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/ItemDetail')
                ->where('unit.unit_code', 'CAM-01-001')
                ->where('canProcessLoan', false)
            );

        // Auditor sees item without checkout or edit actions
        $auditor = $this->createUserWithRole(UserRole::Auditor);
        $this->actingAs($auditor)->get("/item/{$unit->qr_token}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canProcessLoan', false)
                ->where('canEditAsset', false)
                ->has('asset.units', 1)
            );

        // Operator sees checkout/checkin and edit actions
        $operator = $this->createUserWithRole(UserRole::Operator);
        $this->actingAs($operator)->get("/item/{$unit->qr_token}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canProcessLoan', true)
                ->where('canEditAsset', true)
            );

        // Batch QR Print page resolves labels
        $this->actingAs($operator)->get("/admin/assets/print-qr?asset_ids={$asset->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Assets/PrintLabels')
                ->has('labels', 1)
                ->where('labels.0.code', 'CAM-01-001')
            );
    }
}
