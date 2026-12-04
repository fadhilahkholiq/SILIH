<?php

namespace Tests\Feature;

use App\Enums\AssetType;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\AssetLocationMovement;
use App\Models\Category;
use App\Models\Location;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class LocationAndCsvImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useTempLockPath(true);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_location_move_updates_asset_and_records_movement_log(): void
    {
        $operator = $this->createUserWithRole(UserRole::Operator);
        $category = Category::query()->create(['name' => 'Umum', 'slug' => 'umum']);

        $locA = Location::query()->create(['code' => 'GDG-A', 'name' => 'Gudang A']);
        $locB = Location::query()->create(['code' => 'GDG-B', 'name' => 'Gudang B']);

        $asset = Asset::query()->create([
            'category_id' => $category->id,
            'location_id' => $locA->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'TND-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Tenda Lipat 3x3',
            'slug' => 'tenda-lipat-3x3',
            'total_quantity' => 4,
            'available_quantity' => 4,
        ]);

        $this->actingAs($operator)->post('/admin/locations/move', [
            'asset_id' => $asset->id,
            'to_location_id' => $locB->id,
            'quantity' => 4,
            'notes' => 'Pindah ke gudang timur',
        ])->assertRedirect();

        $this->assertSame($locB->id, $asset->fresh()->location_id);

        $movement = AssetLocationMovement::query()->where('asset_id', $asset->id)->first();
        $this->assertNotNull($movement);
        $this->assertSame($locA->id, $movement->from_location_id);
        $this->assertSame($locB->id, $movement->to_location_id);
        $this->assertSame($operator->id, $movement->moved_by);

        // Circular parent location rejected
        $this->actingAs($operator)->patch("/admin/locations/{$locA->id}", [
            'parent_id' => $locA->id,
            'code' => 'GDG-A',
            'name' => 'Gudang A',
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_csv_import_creates_assets_atomically_and_rolls_back_on_row_errors(): void
    {
        $superAdmin = $this->createUserWithRole(UserRole::SuperAdmin);
        Category::query()->create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
            'custom_field_schema' => [
                ['key' => 'watt', 'label' => 'Daya (Watt)', 'type' => 'number', 'required' => true],
            ],
        ]);
        Location::query()->create(['code' => 'RAK-01', 'name' => 'Rak 01']);

        // Invalid CSV (row 3 has missing category + invalid JSON) rolls back row 2 atomically
        $badCsv = implode("\n", [
            'sku,name,asset_type,category_slug,location_code,total_quantity,is_public,deposit_amount,description,usage_guide,custom_attributes_json',
            'PRJ-01,Proyektor HD,serialized,elektronik,RAK-01,2,true,0,Proyektor ruang rapat,Matikan setelah pakai,"{""watt"": 250}"',
            'BAD-01,Speaker Rusak,bulk,missing-cat,RAK-01,5,true,0,,,not-json',
        ]);

        $badFile = UploadedFile::fake()->createWithContent('bad-assets.csv', $badCsv);

        $this->actingAs($superAdmin)
            ->post('/admin/assets/import', ['file' => $badFile])
            ->assertSessionHasErrors(['file', 'import_errors']);

        $this->assertDatabaseMissing('assets', ['sku' => 'PRJ-01']);

        // Valid CSV imports both bulk and serialized (with units)
        $goodCsv = implode("\n", [
            'sku,name,asset_type,category_slug,location_code,total_quantity,is_public,deposit_amount,description,usage_guide,custom_attributes_json',
            'PRJ-01,Proyektor HD,serialized,elektronik,RAK-01,2,true,0,Proyektor ruang rapat,Matikan setelah pakai,"{""watt"": 250}"',
            'KBL-01,Kabel HDMI 5M,bulk,elektronik,RAK-01,8,true,0,Kabel HDMI panjang,,"{""watt"": 0}"',
        ]);

        $goodFile = UploadedFile::fake()->createWithContent('good-assets.csv', $goodCsv);

        $this->actingAs($superAdmin)
            ->post('/admin/assets/import', ['file' => $goodFile])
            ->assertRedirect(route('admin.assets.index'));

        $proj = Asset::query()->where('sku', 'PRJ-01')->firstOrFail();
        $this->assertSame(2, $proj->total_quantity);
        $this->assertCount(2, $proj->units);

        $cable = Asset::query()->where('sku', 'KBL-01')->firstOrFail();
        $this->assertSame(8, $cable->total_quantity);
        $this->assertSame(8, $cable->available_quantity);

        $this->actingAs($superAdmin)
            ->get('/admin/assets/import/template')
            ->assertOk();
    }
}
