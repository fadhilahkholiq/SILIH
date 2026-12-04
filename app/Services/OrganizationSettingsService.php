<?php

namespace App\Services;

use App\Enums\SettingGroup;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class OrganizationSettingsService
{
    public const CACHE_KEY = 'silih.organization';

    /**
     * @return array{
     *     name: string,
     *     short_name: string,
     *     tagline: string,
     *     logo_url: ?string,
     *     email: ?string,
     *     phone: ?string,
     *     address: ?string,
     *     timezone: string,
     *     locale: string,
     *     currency: string,
     *     default_requires_approval: bool
     * }
     */
    public function all(): array
    {
        $defaults = [
            'name' => (string) config('app.name', 'SILIH'),
            'short_name' => 'SILIH',
            'tagline' => 'Sistem Informasi Layanan Inventaris dan Hak Pakai',
            'logo_url' => null,
            'email' => null,
            'phone' => null,
            'address' => null,
            'timezone' => (string) config('app.timezone', 'Asia/Jakarta'),
            'locale' => (string) config('app.locale', 'id'),
            'currency' => 'IDR',
            'default_requires_approval' => false,
        ];

        try {
            return Cache::remember(self::CACHE_KEY, 3600, function () use ($defaults): array {
                if (! Schema::hasTable('settings')) {
                    return $defaults;
                }

                $rows = Setting::query()
                    ->where('group', SettingGroup::Organization->value)
                    ->pluck('value', 'key');

                $logoPath = $rows->get('org.logo_path');

                return [
                    'name' => (string) ($rows->get('org.name') ?? $defaults['name']),
                    'short_name' => (string) ($rows->get('org.short_name') ?? $defaults['short_name']),
                    'tagline' => (string) ($rows->get('org.tagline') ?? $defaults['tagline']),
                    'logo_url' => is_string($logoPath) && $logoPath !== '' ? Storage::disk('public')->url($logoPath) : null,
                    'email' => $rows->get('org.email'),
                    'phone' => $rows->get('org.phone'),
                    'address' => $rows->get('org.address'),
                    'timezone' => (string) ($rows->get('org.timezone') ?? $defaults['timezone']),
                    'locale' => (string) ($rows->get('org.locale') ?? $defaults['locale']),
                    'currency' => (string) ($rows->get('org.currency') ?? $defaults['currency']),
                    'default_requires_approval' => (bool) ($rows->get('org.default_requires_approval') ?? false),
                ];
            });
        } catch (Throwable) {
            return $defaults;
        }
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
