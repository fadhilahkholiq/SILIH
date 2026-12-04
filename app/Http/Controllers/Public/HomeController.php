<?php

namespace App\Http\Controllers\Public;

use App\Enums\AssetStatus;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Category;
use App\Services\FeatureToggleService;
use App\Services\OrganizationSettingsService;
use App\Services\SeoService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __construct(
        private readonly FeatureToggleService $featureToggles,
        private readonly OrganizationSettingsService $organizationSettings,
        private readonly SeoService $seo,
    ) {}

    public function index(Request $request): Response
    {
        $publicCatalogEnabled = $this->featureToggles->isEnabled('public_catalog');
        $org = $this->organizationSettings->all();
        $siteName = $org['name'] !== '' ? $org['name'] : (string) config('app.name', 'SILIH');
        $shortName = $org['short_name'] !== '' ? $org['short_name'] : $siteName;

        $baseQuery = Asset::query()
            ->where('is_public', true)
            ->where('status', AssetStatus::Active->value);

        $totalAssets = (clone $baseQuery)->count();
        $availableNow = (int) (clone $baseQuery)->sum('available_quantity');
        $categoriesCount = Category::query()->count();

        $featuredAssets = $publicCatalogEnabled
            ? (clone $baseQuery)
                ->where('available_quantity', '>', 0)
                ->with(['category:id,name,slug', 'location:id,code,name'])
                ->latest('id')
                ->limit(4)
                ->get()
            : [];

        $websiteSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $siteName,
            'alternateName' => $shortName,
            'url' => url('/'),
            'description' => __('home.hero_subtitle'),
        ];

        if ($publicCatalogEnabled) {
            $websiteSchema['potentialAction'] = [
                '@type' => 'SearchAction',
                'target' => route('catalog.index').'?search={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ];
        }

        $orgSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $siteName,
            'url' => url('/'),
            'logo' => $org['logo_url'] ?: asset('favicon.svg'),
            'email' => $org['email'] ?: null,
            'telephone' => $org['phone'] ?: null,
            'address' => $org['address'] ?: null,
        ], fn ($value) => $value !== null);

        $this->seo->apply($request, [
            'title' => $shortName.' — '.__('home.hero_title'),
            'description' => __('home.hero_subtitle'),
            'canonical' => url('/'),
            'robots' => 'index, follow',
            'schemas' => [$websiteSchema, $orgSchema],
        ]);

        return Inertia::render('Public/Home', [
            'stats' => [
                'total_assets' => $totalAssets,
                'available_now' => $availableNow,
                'categories_count' => $categoriesCount,
            ],
            'featuredAssets' => $featuredAssets,
        ]);
    }

    public function catalog(): Response
    {
        return Inertia::render('Public/CatalogPlaceholder');
    }
}
