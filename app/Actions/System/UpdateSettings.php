<?php

namespace App\Actions\System;

use App\Enums\SettingGroup;
use App\Models\Setting;
use App\Models\User;
use App\Services\OrganizationSettingsService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UpdateSettings
{
    public function __construct(
        private readonly OrganizationSettingsService $organizationSettings,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(
        SettingGroup $group,
        array $data,
        ?User $actor = null,
        ?UploadedFile $logo = null,
        bool $removeLogo = false,
    ): void {
        $oldLogoPath = null;
        $newLogoPath = null;

        if ($group === SettingGroup::Organization) {
            $oldLogoPath = Setting::query()->where('key', 'org.logo_path')->value('value');
            $newLogoPath = is_string($oldLogoPath) ? $oldLogoPath : null;

            if ($removeLogo) {
                $newLogoPath = null;
            }

            if ($logo !== null) {
                $newLogoPath = $logo->store('org', 'public');
            }
        }

        DB::transaction(function () use ($group, $data, $actor, $newLogoPath, $logo, $removeLogo): void {
            $prefix = match ($group) {
                SettingGroup::Organization => 'org',
                SettingGroup::Notifications => 'notifications',
                SettingGroup::Numbering => 'numbering',
                SettingGroup::Features => 'features',
            };

            foreach ($data as $field => $value) {
                if ($field === 'logo' || $field === 'remove_logo') {
                    continue;
                }

                Setting::query()->updateOrCreate(
                    ['key' => "{$prefix}.{$field}"],
                    [
                        'group' => $group->value,
                        'value' => $value,
                        'updated_by' => $actor?->id,
                    ],
                );
            }

            if ($group === SettingGroup::Organization && ($logo !== null || $removeLogo)) {
                Setting::query()->updateOrCreate(
                    ['key' => 'org.logo_path'],
                    [
                        'group' => SettingGroup::Organization->value,
                        'value' => $newLogoPath,
                        'updated_by' => $actor?->id,
                    ],
                );
            }
        });

        if (is_string($oldLogoPath) && $oldLogoPath !== '' && $oldLogoPath !== $newLogoPath) {
            Storage::disk('public')->delete($oldLogoPath);
        }

        $this->organizationSettings->clearCache();
    }
}
