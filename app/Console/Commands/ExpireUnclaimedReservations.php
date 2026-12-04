<?php

namespace App\Console\Commands;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Services\PolicyEngineService;
use Illuminate\Console\Command;

class ExpireUnclaimedReservations extends Command
{
    protected $signature = 'silih:expire-reservations';

    protected $description = 'Expire approved reservations that were not converted to loans past the grace period.';

    public function handle(PolicyEngineService $policyEngine): int
    {
        $globalPolicy = $policyEngine->resolvePolicy(null);
        $graceDays = max(0, (int) $globalPolicy->grace_period_days);
        $cutoff = now()->subDays($graceDays);

        $expired = Reservation::query()
            ->where('status', ReservationStatus::Approved->value)
            ->where('start_at', '<=', $cutoff)
            ->update(['status' => ReservationStatus::Expired->value]);

        $this->info("Expired {$expired} unclaimed reservations.");

        return self::SUCCESS;
    }
}
