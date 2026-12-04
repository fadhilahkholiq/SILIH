<?php

namespace Tests\Feature;

use App\Enums\AssetType;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Location;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class Phase1RbacBoundariesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useTempLockPath(true);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_member_cannot_access_admin_catalog_or_locations(): void
    {
        $member = $this->createUserWithRole(UserRole::Member);

        $this->actingAs($member)->get('/admin/categories')->assertForbidden();
        $this->actingAs($member)->get('/admin/locations')->assertForbidden();
        $this->actingAs($member)->get('/admin/assets')->assertForbidden();
        $this->actingAs($member)->get('/admin/assets/print-qr')->assertForbidden();
        $this->actingAs($member)->get('/admin/assets/import')->assertForbidden();
    }

    public function test_auditor_is_strictly_read_only_across_phase_1_endpoints(): void
    {
        $auditor = $this->createUserWithRole(UserRole::Auditor);
        $category = Category::query()->create(['name' => 'Audio', 'slug' => 'audio']);
        $location = Location::query()->create(['code' => 'GDG-01', 'name' => 'Gudang']);
        $asset = Asset::query()->create([
            'category_id' => $category->id,
            'location_id' => $location->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'SPK-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Speaker Aktif',
            'slug' => 'speaker-aktif',
        ]);

        // Read allowed
        $this->actingAs($auditor)->get('/admin/categories')->assertOk();
        $this->actingAs($auditor)->get('/admin/locations')->assertOk();
        $this->actingAs($auditor)->get('/admin/assets')->assertOk();
        $this->actingAs($auditor)->get("/admin/assets/{$asset->id}")->assertOk();
        $this->actingAs($auditor)->get('/admin/assets/print-qr')->assertOk();

        // Write denied
        $this->actingAs($auditor)->post('/admin/categories', ['name' => 'Blocked'])->assertForbidden();
        $this->actingAs($auditor)->post('/admin/locations', ['code' => 'BLK', 'name' => 'Blocked'])->assertForbidden();
        $this->actingAs($auditor)->post('/admin/locations/move', [
            'asset_id' => $asset->id,
            'to_location_id' => $location->id,
        ])->assertForbidden();
        $this->actingAs($auditor)->post('/admin/assets', [
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'BLK-01',
            'name' => 'Blocked',
        ])->assertForbidden();
        $this->actingAs($auditor)->get('/admin/assets/import')->assertForbidden();
    }

    public function test_operator_cannot_access_csv_import_reserved_for_super_admin(): void
    {
        $operator = $this->createUserWithRole(UserRole::Operator);
        $csv = UploadedFile::fake()->createWithContent('test.csv', "sku,name\nA,B");

        $this->actingAs($operator)->get('/admin/assets/import')->assertForbidden();
        $this->actingAs($operator)->get('/admin/assets/import/template')->assertForbidden();
        $this->actingAs($operator)->post('/admin/assets/import', ['file' => $csv])->assertForbidden();
    }
}
