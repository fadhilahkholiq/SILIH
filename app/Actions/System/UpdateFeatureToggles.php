<?php

namespace App\Actions\System;

use App\Models\User;
use App\Services\FeatureToggleService;
use Illuminate\Support\Facades\DB;

class UpdateFeatureToggles
{
    public function __construct(
        private readonly FeatureToggleService $featureToggles,
    ) {}

    /**
     * @param  array<string, bool>  $features
     */
    public function execute(array $features, ?User $actor = null): void
    {
        DB::transaction(function () use ($features, $actor): void {
            foreach ($features as $key => $enabled) {
                if (array_key_exists($key, FeatureToggleService::DEFAULTS)) {
                    $this->featureToggles->set($key, (bool) $enabled, $actor?->id);
                }
            }
        });
    }
}
