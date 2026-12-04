<?php

namespace Tests\Feature;

use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Setting;
use App\Services\FeatureToggleService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SeoMetadataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useTempLockPath(true);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_pages_emit_server_side_seo_metadata_and_json_ld(): void
    {
        $category = Category::query()->create(['name' => 'Sains', 'slug' => 'sains']);

        $publicAsset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'SCI-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Mikroskop Optik',
            'slug' => 'mikroskop-optik',
            'description' => 'Mikroskop optik untuk edukasi komunitas.',
            'is_public' => true,
            'total_quantity' => 3,
            'available_quantity' => 2,
            'status' => AssetStatus::Active->value,
        ]);

        // 1. Home page
        $home = $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home')
                ->where('seo.robots', 'index, follow')
                ->where('seo.og_type', 'website')
            );

        $homeHtml = $home->getContent();
        $this->assertIsString($homeHtml);
        $this->assertStringContainsString('name="robots" content="index, follow"', $homeHtml);
        $this->assertStringContainsString('rel="canonical"', $homeHtml);
        $this->assertStringContainsString('property="og:title"', $homeHtml);
        $this->assertStringContainsString('name="twitter:card"', $homeHtml);
        $this->assertStringContainsString('"@type":"WebSite"', $homeHtml);
        $this->assertStringContainsString('"@type":"SearchAction"', $homeHtml);
        $this->assertStringContainsString('favicon.svg', $homeHtml);

        // 2. Public catalog & category filtering
        $this->get('/catalog')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Catalog')
                ->where('seo.robots', 'index, follow')
            );

        $this->get("/catalog?category_id={$category->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('seo.robots', 'index, follow')
                ->where('seo.canonical', route('catalog.index', ['category_id' => $category->id]))
            );

        $this->get('/catalog?search=mikroskop')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('seo.robots', 'noindex, follow')
            );

        // 3. Public item detail emits Product & BreadcrumbList schema
        $itemResponse = $this->get("/item/{$publicAsset->qr_token}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/ItemDetail')
                ->where('seo.robots', 'index, follow')
                ->where('seo.og_type', 'product')
            );

        $itemHtml = $itemResponse->getContent();
        $this->assertIsString($itemHtml);
        $this->assertStringContainsString('"@type":"Product"', $itemHtml);
        $this->assertStringContainsString('https://schema.org/InStock', $itemHtml);
        $this->assertStringContainsString('"@type":"BreadcrumbList"', $itemHtml);

        // 4. Guidelines page
        $this->get('/guidelines')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Guidelines')
                ->where('seo.robots', 'index, follow')
            );
    }

    public function test_private_routes_and_private_assets_emit_noindex(): void
    {
        $category = Category::query()->create(['name' => 'Internal', 'slug' => 'internal']);

        $privateAsset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'INT-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Kunci Gudang',
            'slug' => 'kunci-gudang',
            'is_public' => false,
            'total_quantity' => 1,
            'available_quantity' => 1,
            'status' => AssetStatus::Active->value,
        ]);

        // Guest login page must be noindex
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('seo.robots', 'noindex, nofollow'));

        // Staff inspecting private asset must still emit noindex, nofollow
        $operator = $this->createUserWithRole(UserRole::Operator);
        $this->actingAs($operator)->get("/item/{$privateAsset->qr_token}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('seo.robots', 'noindex, nofollow'));

        // Authenticated dashboard must emit noindex, nofollow
        $this->actingAs($operator)->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('seo.robots', 'noindex, nofollow'));
    }

    public function test_robots_txt_and_sitemap_xml_respect_visibility_and_feature_toggle(): void
    {
        $category = Category::query()->create(['name' => 'Buku', 'slug' => 'buku']);
        $emptyCategory = Category::query()->create(['name' => 'Kosong', 'slug' => 'kosong']);

        $publicAsset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'BK-01',
            'qr_token' => 'pub-token-001',
            'name' => 'Buku Panduan',
            'slug' => 'buku-panduan',
            'is_public' => true,
            'total_quantity' => 2,
            'available_quantity' => 2,
            'status' => AssetStatus::Active->value,
        ]);

        $privateAsset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'PRIV-01',
            'qr_token' => 'priv-token-999',
            'name' => 'Aset Rahasia',
            'slug' => 'aset-rahasia',
            'is_public' => false,
            'total_quantity' => 1,
            'available_quantity' => 1,
            'status' => AssetStatus::Active->value,
        ]);

        Cache::flush();

        // Robots.txt with public_catalog enabled
        $robots = $this->get('/robots.txt')->assertOk();
        $robots->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $robotsContent = $robots->getContent();
        $this->assertIsString($robotsContent);
        $this->assertStringContainsString('Disallow: /admin', $robotsContent);
        $this->assertStringContainsString('Disallow: /member', $robotsContent);
        $this->assertStringContainsString('Sitemap: '.url('/sitemap.xml'), $robotsContent);
        $this->assertStringNotContainsString('Disallow: /catalog', $robotsContent);

        // Sitemap.xml includes public assets & populated categories, excludes private assets & empty categories
        $sitemap = $this->get('/sitemap.xml')->assertOk();
        $sitemap->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = $sitemap->getContent();
        $this->assertIsString($xml);
        $this->assertStringContainsString('<loc>'.url('/').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.route('catalog.guidelines').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.route('catalog.index').'</loc>', $xml);
        $this->assertStringContainsString(route('catalog.item', ['token' => $publicAsset->qr_token]), $xml);
        $this->assertStringNotContainsString($privateAsset->qr_token, $xml);
        $this->assertStringNotContainsString("category_id={$emptyCategory->id}", $xml);

        // Disable public_catalog feature toggle
        Setting::query()->where('key', 'features.public_catalog')->update(['value' => false]);
        app(FeatureToggleService::class)->clearCache();
        Cache::flush();

        $robotsDisabled = $this->get('/robots.txt')->assertOk()->getContent();
        $this->assertIsString($robotsDisabled);
        $this->assertStringContainsString('Disallow: /catalog', $robotsDisabled);
        $this->assertStringContainsString('Disallow: /item/', $robotsDisabled);

        $xmlDisabled = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertIsString($xmlDisabled);
        $this->assertStringNotContainsString(route('catalog.index'), $xmlDisabled);
        $this->assertStringNotContainsString($publicAsset->qr_token, $xmlDisabled);
    }
}
