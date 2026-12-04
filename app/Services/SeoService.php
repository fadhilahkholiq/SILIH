<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SeoService
{
    public const REQUEST_ATTRIBUTE = 'silih_seo';

    public function __construct(
        private readonly OrganizationSettingsService $organizationSettings,
    ) {}

    /**
     * @param  array{
     *     title?: string,
     *     description?: string,
     *     canonical?: string,
     *     robots?: string,
     *     og_type?: string,
     *     image?: ?string,
     *     schemas?: list<array<string, mixed>>
     * }  $overrides
     * @return array{
     *     title: string,
     *     description: string,
     *     canonical: string,
     *     robots: string,
     *     og_type: string,
     *     image: string,
     *     site_name: string,
     *     locale: string,
     *     alternate_locale: string,
     *     schemas: list<array<string, mixed>>
     * }
     */
    public function build(?Request $request = null, array $overrides = []): array
    {
        $org = $this->organizationSettings->all();
        $appLocale = app()->getLocale();
        $siteName = $org['name'] !== '' ? $org['name'] : (string) config('app.name', 'SILIH');
        $shortName = $org['short_name'] !== '' ? $org['short_name'] : $siteName;

        $defaultTitle = $shortName.' — '.__('common.app_full_name');
        $defaultDescription = $this->cleanDescription(
            __('seo.default_description', ['org' => $siteName]),
        );

        $defaultImage = $org['logo_url'] ?: asset('favicon.svg');
        $canonical = $overrides['canonical'] ?? ($request ? $request->url() : url('/'));

        return [
            'title' => $overrides['title'] ?? $defaultTitle,
            'description' => $this->cleanDescription($overrides['description'] ?? $defaultDescription),
            'canonical' => $canonical,
            'robots' => $overrides['robots'] ?? 'noindex, nofollow',
            'og_type' => $overrides['og_type'] ?? 'website',
            'image' => ($overrides['image'] ?? null) ?: $defaultImage,
            'site_name' => $siteName,
            'locale' => $appLocale === 'en' ? 'en_US' : 'id_ID',
            'alternate_locale' => $appLocale === 'en' ? 'id_ID' : 'en_US',
            'schemas' => $overrides['schemas'] ?? [],
        ];
    }

    /**
     * Attach request-scoped SEO metadata picked up by Inertia and app.blade.php.
     *
     * @param  array{
     *     title?: string,
     *     description?: string,
     *     canonical?: string,
     *     robots?: string,
     *     og_type?: string,
     *     image?: ?string,
     *     schemas?: list<array<string, mixed>>
     * }  $overrides
     * @return array<string, mixed>
     */
    public function apply(Request $request, array $overrides = []): array
    {
        $seo = $this->build($request, $overrides);
        $request->attributes->set(self::REQUEST_ATTRIBUTE, $seo);

        return $seo;
    }

    public function cleanDescription(string $text, int $limit = 160): string
    {
        $normalized = preg_replace('/\s+/', ' ', trim(strip_tags($text))) ?? '';

        return Str::limit($normalized, $limit, '');
    }
}
