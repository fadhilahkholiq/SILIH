<?php

namespace App\Http\Controllers\Public;

use App\Enums\AssetStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetUnit;
use App\Models\Category;
use App\Services\FeatureToggleService;
use App\Services\OrganizationSettingsService;
use App\Services\SeoService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function __construct(
        private readonly FeatureToggleService $featureToggles,
        private readonly OrganizationSettingsService $organizationSettings,
        private readonly SeoService $seo,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category_id');
        $assetType = $request->query('asset_type');
        $availableOnly = $request->boolean('available_only');

        $categories = Category::query()->orderBy('name')->get(['id', 'name', 'slug']);
        $activeCategory = $categoryId
            ? $categories->firstWhere('id', (int) $categoryId)
            : null;

        $assets = Asset::query()
            ->where('is_public', true)
            ->where('status', AssetStatus::Active->value)
            ->with(['category:id,name,slug', 'location:id,code,name'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($assetType, fn ($q) => $q->where('asset_type', $assetType))
            ->when($availableOnly, fn ($q) => $q->where('available_quantity', '>', 0))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $org = $this->organizationSettings->all();
        $siteName = $org['name'] !== '' ? $org['name'] : (string) config('app.name', 'SILIH');
        $shortName = $org['short_name'] !== '' ? $org['short_name'] : $siteName;

        $pageTitle = $activeCategory
            ? __('seo.catalog_category_title', [
                'category' => $activeCategory->name,
                'catalog' => __('catalog.public_catalog_title'),
            ]).' — '.$shortName
            : __('catalog.public_catalog_title').' — '.$shortName;

        $pageDescription = $activeCategory
            ? __('seo.catalog_category_description', [
                'category' => $activeCategory->name,
                'org' => $siteName,
            ])
            : __('catalog.public_catalog_subtitle');

        $canonical = $activeCategory
            ? route('catalog.index', ['category_id' => $activeCategory->id])
            : route('catalog.index');

        $breadcrumbItems = [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => __('nav.home'),
                'item' => url('/'),
            ],
            [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => __('catalog.public_catalog_title'),
                'item' => route('catalog.index'),
            ],
        ];

        if ($activeCategory) {
            $breadcrumbItems[] = [
                '@type' => 'ListItem',
                'position' => 3,
                'name' => $activeCategory->name,
                'item' => $canonical,
            ];
        }

        $this->seo->apply($request, [
            'title' => $pageTitle,
            'description' => $pageDescription,
            'canonical' => $canonical,
            'robots' => $search !== '' || $availableOnly || $assetType ? 'noindex, follow' : 'index, follow',
            'schemas' => [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'CollectionPage',
                    'name' => $pageTitle,
                    'description' => $pageDescription,
                    'url' => $canonical,
                ],
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => $breadcrumbItems,
                ],
            ],
        ]);

        return Inertia::render('Public/Catalog', [
            'assets' => $assets,
            'categories' => $categories,
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId ? (string) $categoryId : '',
                'asset_type' => $assetType ? (string) $assetType : '',
                'available_only' => $availableOnly,
            ],
        ]);
    }

    public function showItem(Request $request, string $token): Response
    {
        $user = $request->user();
        $isStaff = $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::Operator->value,
            UserRole::Auditor->value,
        ]);

        $publicCatalogEnabled = $this->featureToggles->isEnabled('public_catalog');
        if (! $publicCatalogEnabled && ! $isStaff) {
            abort(404);
        }

        $unit = AssetUnit::query()
            ->where('qr_token', $token)
            ->with([
                'asset.category:id,name,slug,custom_field_schema',
                'asset.location:id,parent_id,code,name',
                'asset.location.parent:id,parent_id,code,name',
                'asset.location.parent.parent:id,code,name',
                'location:id,parent_id,code,name',
                'location.parent:id,parent_id,code,name',
                'location.parent.parent:id,code,name',
            ])
            ->first();

        $asset = $unit?->asset ?? Asset::query()
            ->where('qr_token', $token)
            ->with([
                'category:id,name,slug,custom_field_schema',
                'location:id,parent_id,code,name',
                'location.parent:id,parent_id,code,name',
                'location.parent.parent:id,code,name',
            ])
            ->first();

        if ($asset === null) {
            abort(404);
        }

        if (! $isStaff && (! $asset->is_public || $asset->status !== AssetStatus::Active)) {
            abort(404);
        }

        $asset->loadMissing([
            'units' => fn ($q) => $q->with('location:id,parent_id,code,name')->orderBy('unit_code'),
            'kitItems.componentAsset:id,name,sku,asset_type,qr_token',
            'kitItems.componentUnit:id,unit_code',
        ]);

        $canProcessLoan = $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::Operator->value,
        ]);
        $canEditAsset = $user !== null && $user->can('catalog.manage');
        $scanCode = $unit?->unit_code ?? $asset->sku;

        $org = $this->organizationSettings->all();
        $shortName = $org['short_name'] !== '' ? $org['short_name'] : (string) config('app.name', 'SILIH');
        $itemLabel = $unit ? "{$asset->name} ({$unit->unit_code})" : $asset->name;
        $isIndexable = $publicCatalogEnabled && $asset->is_public && $asset->status === AssetStatus::Active && $unit === null;
        $isAvailable = $unit ? $unit->status->value === 'available' : $asset->available_quantity > 0;

        $description = $asset->description
            ? $this->seo->cleanDescription($asset->description)
            : __('seo.item_fallback_description', [
                'name' => $asset->name,
                'sku' => $scanCode,
                'category' => $asset->category?->name ?? __('catalog.category_label'),
            ]);

        $canonical = route('catalog.item', ['token' => $asset->qr_token]);

        $schemas = [];
        if ($isIndexable) {
            $breadcrumbItems = [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => __('nav.home'),
                    'item' => url('/'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => __('catalog.public_catalog_title'),
                    'item' => route('catalog.index'),
                ],
            ];
            if ($asset->category) {
                $breadcrumbItems[] = [
                    '@type' => 'ListItem',
                    'position' => 3,
                    'name' => $asset->category->name,
                    'item' => route('catalog.index', ['category_id' => $asset->category->id]),
                ];
            }
            $breadcrumbItems[] = [
                '@type' => 'ListItem',
                'position' => count($breadcrumbItems) + 1,
                'name' => $asset->name,
                'item' => $canonical,
            ];

            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => $breadcrumbItems,
            ];

            $schemas[] = array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => $asset->name,
                'sku' => $asset->sku,
                'description' => $description,
                'image' => $asset->image_url ?: null,
                'category' => $asset->category?->name,
                'offers' => [
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => $org['currency'] ?: 'IDR',
                    'availability' => $isAvailable
                        ? 'https://schema.org/InStock'
                        : 'https://schema.org/OutOfStock',
                    'url' => $canonical,
                ],
            ], fn ($value) => $value !== null);
        }

        $this->seo->apply($request, [
            'title' => $itemLabel.' — '.$shortName,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => $isIndexable ? 'index, follow' : 'noindex, nofollow',
            'og_type' => 'product',
            'image' => $asset->image_url ?: null,
            'schemas' => $schemas,
        ]);

        return Inertia::render('Public/ItemDetail', [
            'asset' => $asset,
            'unit' => $unit,
            'canProcessLoan' => $canProcessLoan,
            'canEditAsset' => $canEditAsset,
            'scanCode' => $scanCode,
        ]);
    }
}
