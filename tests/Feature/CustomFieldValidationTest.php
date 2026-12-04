<?php

namespace Tests\Feature;

use App\Enums\AssetType;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\Category;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomFieldValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useTempLockPath(true);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_category_schema_validates_asset_custom_attributes_for_valid_and_invalid_inputs(): void
    {
        $operator = $this->createUserWithRole(UserRole::Operator);

        $this->actingAs($operator)->post('/admin/categories', [
            'name' => 'Tabung Oksigen',
            'custom_field_schema' => [
                ['key' => 'capacity_liters', 'label' => 'Kapasitas', 'type' => 'number', 'required' => true],
                ['key' => 'hydro_test_due', 'label' => 'Uji Hidrostatik', 'type' => 'date', 'required' => false],
                ['key' => 'regulator_type', 'label' => 'Tipe Regulator', 'type' => 'select', 'required' => true, 'options' => ['Standar', 'Medis']],
                ['key' => 'includes_trolley', 'label' => 'Termasuk Troli', 'type' => 'boolean', 'required' => false],
            ],
        ])->assertRedirect();

        $category = Category::query()->where('name', 'Tabung Oksigen')->firstOrFail();

        // Invalid: missing required fields, bad number, bad date, invalid select option
        $this->actingAs($operator)->post('/admin/assets', [
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'O2-BAD',
            'name' => 'Tabung 6L Invalid',
            'total_quantity' => 3,
            'custom_attributes' => [
                'capacity_liters' => 'not-a-number',
                'hydro_test_due' => '2026-02-30',
                'regulator_type' => 'InvalidChoice',
            ],
        ])->assertSessionHasErrors([
            'custom_attributes.capacity_liters',
            'custom_attributes.hydro_test_due',
            'custom_attributes.regulator_type',
        ]);

        // Valid input succeeds and normalizes types
        $this->actingAs($operator)->post('/admin/assets', [
            'category_id' => $category->id,
            'asset_type' => AssetType::Serialized->value,
            'sku' => 'O2-6L',
            'name' => 'Tabung Oksigen 6L',
            'initial_units_count' => 1,
            'custom_attributes' => [
                'capacity_liters' => '6',
                'hydro_test_due' => '2027-06-01',
                'regulator_type' => 'Medis',
                'includes_trolley' => true,
            ],
        ])->assertRedirect();

        $asset = Asset::query()->where('sku', 'O2-6L')->firstOrFail();
        $this->assertSame(6, $asset->custom_attributes['capacity_liters']);
        $this->assertSame('2027-06-01', $asset->custom_attributes['hydro_test_due']);
        $this->assertSame('Medis', $asset->custom_attributes['regulator_type']);
        $this->assertTrue($asset->custom_attributes['includes_trolley']);

        // Unit override allows omitting mandatory parent fields while rejecting invalid types
        $this->actingAs($operator)->post("/admin/assets/{$asset->id}/units", [
            'custom_attributes' => [
                'hydro_test_due' => 'not-a-date',
            ],
        ])->assertSessionHasErrors(['custom_attributes.hydro_test_due']);

        $this->actingAs($operator)->post("/admin/assets/{$asset->id}/units", [
            'custom_attributes' => [
                'hydro_test_due' => '2028-01-15',
            ],
        ])->assertRedirect();

        $this->assertSame(2, $asset->fresh()->units()->count());
    }
}
