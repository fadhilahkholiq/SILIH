<?php

namespace App\Actions\Reservations;

use App\Enums\WaitlistStatus;
use App\Models\Waitlist;
use Illuminate\Support\Facades\DB;

class CancelWaitlist
{
    public function execute(Waitlist $waitlist): Waitlist
    {
        return DB::transaction(function () use ($waitlist): Waitlist {
            $locked = Waitlist::query()->whereKey($waitlist->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, [WaitlistStatus::Waiting, WaitlistStatus::Notified], true)) {
                $locked->update(['status' => WaitlistStatus::Cancelled->value]);
            }

            return $locked->fresh();
        });
    }
}
