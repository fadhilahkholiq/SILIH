<?php

namespace App\Notifications;

use App\Models\Asset;
use App\Models\Waitlist;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class WaitlistAvailableNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Waitlist $waitlist,
        public readonly Asset $asset,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'waitlist_id' => $this->waitlist->id,
            'asset_id' => $this->asset->id,
            'asset_name' => $this->asset->name,
            'sku' => $this->asset->sku,
            'notified_at' => $this->waitlist->notified_at?->toIso8601String(),
        ];
    }
}
