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
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class SeoController extends Controller
{
    public function __construct(
        private readonly FeatureToggleService $featureToggles,
        private readonly OrganizationSettingsService $organizationSettings,
        private readonly SeoService $seo,
    ) {}

    public function guidelines(Request $request): Response
    {
        $org = $this->organizationSettings->all();
        $shortName = $org['short_name'] !== '' ? $org['short_name'] : __('common.app_name');

        $this->seo->apply($request, [
            'title' => __('guidelines.title').' — '.$shortName,
            'description' => __('guidelines.subtitle'),
            'canonical' => route('catalog.guidelines'),
            'robots' => 'index, follow',
            'schemas' => [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'WebPage',
                    'name' => __('guidelines.title'),
                    'description' => __('guidelines.subtitle'),
                    'url' => route('catalog.guidelines'),
                ],
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        [
                            '@type' => 'ListItem',
                            'position' => 1,
                            'name' => __('nav.home'),
                            'item' => url('/'),
                        ],
                        [
                            '@type' => 'ListItem',
                            'position' => 2,
                            'name' => __('guidelines.title'),
                            'item' => route('catalog.guidelines'),
                        ],
                    ],
                ],
            ],
        ]);

        return Inertia::render('Public/Guidelines');
    }

    public function robots(): HttpResponse
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /member',
            'Disallow: /dashboard',
            'Disallow: /install',
            'Disallow: /login',
            'Disallow: /api/',
        ];

        if (! $this->featureToggles->isEnabled('public_catalog')) {
            $lines[] = 'Disallow: /catalog';
            $lines[] = 'Disallow: /item/';
        }

        $lines[] = '';
        $lines[] = 'Sitemap: '.url('/sitemap.xml');

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function sitemap(): HttpResponse
    {
        $publicCatalogEnabled = $this->featureToggles->isEnabled('public_catalog');
        $cacheKey = 'silih.sitemap.'.($publicCatalogEnabled ? 'catalog' : 'minimal');

        $xml = Cache::remember($cacheKey, 600, function () use ($publicCatalogEnabled): string {
            $urls = [
                [
                    'loc' => url('/'),
                    'changefreq' => 'daily',
                    'priority' => '1.0',
                    'lastmod' => null,
                ],
                [
                    'loc' => route('catalog.guidelines'),
                    'changefreq' => 'monthly',
                    'priority' => '0.6',
                    'lastmod' => null,
                ],
            ];

            if ($publicCatalogEnabled) {
                $urls[] = [
                    'loc' => route('catalog.index'),
                    'changefreq' => 'daily',
                    'priority' => '0.9',
                    'lastmod' => null,
                ];

                $categories = Category::query()
                    ->whereHas('assets', function ($q): void {
                        $q->where('is_public', true)->where('status', AssetStatus::Active->value);
                    })
                    ->orderBy('name')
                    ->get(['id', 'updated_at']);

                foreach ($categories as $category) {
                    $urls[] = [
                        'loc' => route('catalog.index', ['category_id' => $category->id]),
                        'changefreq' => 'weekly',
                        'priority' => '0.7',
                        'lastmod' => $category->updated_at?->toAtomString(),
                    ];
                }

                $assets = Asset::query()
                    ->where('is_public', true)
                    ->where('status', AssetStatus::Active->value)
                    ->orderByDesc('updated_at')
                    ->get(['qr_token', 'updated_at']);

                foreach ($assets as $asset) {
                    $urls[] = [
                        'loc' => route('catalog.item', ['token' => $asset->qr_token]),
                        'changefreq' => 'weekly',
                        'priority' => '0.8',
                        'lastmod' => $asset->updated_at?->toAtomString(),
                    ];
                }
            }

            $nodes = array_map(function (array $entry): string {
                $loc = htmlspecialchars($entry['loc'], ENT_XML1, 'UTF-8');
                $lastmod = $entry['lastmod']
                    ? "\n    <lastmod>".htmlspecialchars($entry['lastmod'], ENT_XML1, 'UTF-8').'</lastmod>'
                    : '';

                return "  <url>\n    <loc>{$loc}</loc>{$lastmod}\n    <changefreq>{$entry['changefreq']}</changefreq>\n    <priority>{$entry['priority']}</priority>\n  </url>";
            }, $urls);

            return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
                ."<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n"
                .implode("\n", $nodes)
                ."\n</urlset>\n";
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
