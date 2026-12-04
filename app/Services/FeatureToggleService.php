<?php

namespace App\Services;

use App\Enums\SettingGroup;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class FeatureToggleService
{
    public const CACHE_KEY = 'silih.features';

    /**
     * Canonical feature toggle keys and their default states.
     *
     * @var array<string, bool>
     */
    public const DEFAULTS = [
        'public_catalog' => true,
        'reservations' => true,
        'waitlist' => true,
        'bast_pdf' => true,
        'deposits' => false,
        'maintenance' => true,
        'policies' => true,
        'webhooks' => false,
    ];

    /**
     * Return all feature toggles keyed by short name (e.g. 'reservations' => true).
     *
     * @return array<string, bool>
     */
    public function all(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, 3600, function (): array {
                if (! Schema::hasTable('settings')) {
                    return self::DEFAULTS;
                }

                $rows = Setting::query()
                    ->where('group', SettingGroup::Features->value)
                    ->get(['key', 'value']);

                $toggles = self::DEFAULTS;

                foreach ($rows as $row) {
                    $shortKey = $this->normalizeKey($row->key);
                    if (array_key_exists($shortKey, $toggles)) {
                        $toggles[$shortKey] = (bool) $row->value;
                    }
                }

                return $toggles;
            });
        } catch (Throwable) {
            return self::DEFAULTS;
        }
    }

    public function isEnabled(string $feature): bool
    {
        $shortKey = $this->normalizeKey($feature);

        return $this->all()[$shortKey] ?? false;
    }

    public function set(string $feature, bool $enabled, ?int $userId = null): void
    {
        $shortKey = $this->normalizeKey($feature);

        if (! array_key_exists($shortKey, self::DEFAULTS)) {
            throw new \InvalidArgumentException("Unknown feature toggle [{$feature}].");
        }

        Setting::query()->updateOrCreate(
            ['key' => "features.{$shortKey}"],
            [
                'group' => SettingGroup::Features->value,
                'value' => $enabled,
                'updated_by' => $userId,
            ],
        );

        $this->clearCache();
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function normalizeKey(string $feature): string
    {
        return str_starts_with($feature, 'features.')
            ? substr($feature, strlen('features.'))
            : $feature;
    }
}
