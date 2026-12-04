<?php

namespace App\Actions\Reservations;

use App\Enums\WaitlistStatus;
use App\Models\Asset;
use App\Models\Waitlist;
use App\Notifications\WaitlistAvailableNotification;
use App\Services\FeatureToggleService;
use Illuminate\Support\Facades\DB;

class NotifyNextWaitlistEntry
{
    public function __construct(
        private readonly FeatureToggleService $featureToggles,
    ) {}

    public function execute(int $assetId): ?Waitlist
    {
        if (! $this->featureToggles->isEnabled('waitlist')) {
            return null;
        }

        return DB::transaction(function () use ($assetId): ?Waitlist {
            $asset = Asset::query()->whereKey($assetId)->first();
            if ($asset === null || $asset->available_quantity < 1) {
                return null;
            }

            $entry = Waitlist::query()
                ->with('borrower.user')
                ->where('asset_id', $assetId)
                ->where('status', WaitlistStatus::Waiting->value)
                ->orderBy('created_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($entry === null) {
                return null;
            }

            $entry->update([
                'status' => WaitlistStatus::Notified->value,
                'notified_at' => now(),
            ]);

            if ($entry->borrower?->user !== null) {
                $entry->borrower->user->notify(new WaitlistAvailableNotification($entry, $asset));
            }

            return $entry->fresh();
        });
    }
}
