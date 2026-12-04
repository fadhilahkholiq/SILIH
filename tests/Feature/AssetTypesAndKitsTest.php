<?php

namespace Tests\Feature;

use App\Enums\AssetType;
use App\Enums\UnitCondition;
use App\Enums\UnitStatus;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\Category;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AssetTypesAndKitsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useTempLockPath(true);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_serialized_asset_syncs_quantities_across_unit_lifecycle(): void
    {
        $operator = $this->createUserWithRole(UserRole::Operator);
        $category = Category::query()->create(['name' => 'Mobilitas', 'slug' => 'mobilitas']);

        $this->actingAs($operator)->post('/admin/assets', [
            'category_id' => $category->id,
            'asset_type' => AssetType::Serialized->value,
            'sku' => 'KRS-01',
            'name' => 'Kursi Roda Standar',
            'initial_units_count' => 2,
        ])->assertRedirect();

        $asset = Asset::query()->where('sku', 'KRS-01')->firstOrFail();
        $this->assertSame(2, $asset->total_quantity);
        $this->assertSame(2, $asset->available_quantity);
        $this->assertCount(2, $asset->units);

        $unit = $asset->units->first();
        $this->assertNotNull($unit);
        $this->assertNotEmpty($unit->unit_code);
        $this->assertNotEmpty($unit->qr_token);

        // Retiring a unit decrements total & available quantities
        $this->actingAs($operator)->patch("/admin/assets/{$asset->id}/units/{$unit->id}", [
            'unit_code' => $unit->unit_code,
            'condition' => UnitCondition::NeedsRepair->value,
            'status' => UnitStatus::Maintenance->value,
        ])->assertRedirect();

        $asset->refresh();
        $this->assertSame(2, $asset->total_quantity);
        $this->assertSame(1, $asset->available_quantity);

        $this->actingAs($operator)->delete("/admin/assets/{$asset->id}/units/{$unit->id}")
            ->assertRedirect();

        $asset->refresh();
        $this->assertSame(1, $asset->total_quantity);
        $this->assertSame(1, $asset->available_quantity);

        // Activity log recorded asset & unit mutations
        $this->assertTrue(Activity::query()->where('subject_type', Asset::class)->where('subject_id', $asset->id)->exists());
    }

    public function test_bulk_stock_adjustment_updates_quantities_and_prevents_negative_stock(): void
    {
        $operator = $this->createUserWithRole(UserRole::Operator);
        $category = Category::query()->create(['name' => 'Tenda', 'slug' => 'tenda']);

        $this->actingAs($operator)->post('/admin/assets', [
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'KRS-LPT',
            'name' => 'Kursi Lipat',
            'total_quantity' => 10,
        ])->assertRedirect();

        $asset = Asset::query()->where('sku', 'KRS-LPT')->firstOrFail();

        $this->actingAs($operator)->post("/admin/assets/{$asset->id}/adjust-stock", [
            'delta' => 5,
            'reason' => 'Donasi baru',
        ])->assertRedirect();

        $this->assertSame(15, $asset->fresh()->total_quantity);
        $this->assertSame(15, $asset->fresh()->available_quantity);

        $this->actingAs($operator)->post("/admin/assets/{$asset->id}/adjust-stock", [
            'delta' => -20,
        ])->assertSessionHasErrors('delta');

        $this->assertSame(15, $asset->fresh()->total_quantity);
    }

    public function test_kit_creation_and_circular_reference_rejection(): void
    {
        $operator = $this->createUserWithRole(UserRole::Operator);
        $category = Category::query()->create(['name' => 'Paket Medis', 'slug' => 'paket-medis']);

        $mic = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'MIC-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Mikrofon Wireless',
            'slug' => 'mikrofon-wireless',
            'total_quantity' => 5,
            'available_quantity' => 5,
        ]);

        // Create Kit A containing mic
        $this->actingAs($operator)->post('/admin/assets', [
            'category_id' => $category->id,
            'asset_type' => AssetType::Kit->value,
            'sku' => 'KIT-A',
            'name' => 'Kit Audio A',
            'kit_items' => [
                ['component_asset_id' => $mic->id, 'quantity' => 2],
            ],
        ])->assertRedirect();

        $kitA = Asset::query()->where('sku', 'KIT-A')->firstOrFail();
        $this->assertCount(1, $kitA->kitItems);

        // Self-reference rejected on update
        $this->actingAs($operator)->patch("/admin/assets/{$kitA->id}", [
            'category_id' => $category->id,
            'sku' => 'KIT-A',
            'name' => 'Kit Audio A',
            'kit_items' => [
                ['component_asset_id' => $kitA->id, 'quantity' => 1],
            ],
        ])->assertSessionHasErrors('kit_items');

        // Create Kit B containing Kit A
        $this->actingAs($operator)->post('/admin/assets', [
            'category_id' => $category->id,
            'asset_type' => AssetType::Kit->value,
            'sku' => 'KIT-B',
            'name' => 'Kit Audio B',
            'kit_items' => [
                ['component_asset_id' => $kitA->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $kitB = Asset::query()->where('sku', 'KIT-B')->firstOrFail();

        // Transitive cycle Kit A -> Kit B -> Kit A must be rejected
        $this->actingAs($operator)->patch("/admin/assets/{$kitA->id}", [
            'category_id' => $category->id,
            'sku' => 'KIT-A',
            'name' => 'Kit Audio A',
            'kit_items' => [
                ['component_asset_id' => $kitB->id, 'quantity' => 1],
            ],
        ])->assertSessionHasErrors('kit_items');
    }
}
