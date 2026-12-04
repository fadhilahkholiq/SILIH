<?php

namespace App\Actions\Reservations;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\User;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApproveReservation
{
    public function __construct(
        private readonly AvailabilityService $availability,
    ) {}

    public function execute(Reservation $reservation, User $reviewer): Reservation
    {
        return DB::transaction(function () use ($reservation, $reviewer): Reservation {
            $locked = Reservation::query()->with('items')->whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ReservationStatus::Pending) {
                throw ValidationException::withMessages([
                    'reservation' => [__('reservations.only_pending_can_review')],
                ]);
            }

            $items = $locked->items->map(fn ($item): array => [
                'asset_id' => $item->asset_id,
                'asset_unit_id' => $item->asset_unit_id,
                'quantity' => $item->quantity,
            ])->all();

            $this->availability->lockAndVerifyCheckout(
                $items,
                CarbonImmutable::instance($locked->start_at),
                CarbonImmutable::instance($locked->end_at),
                excludeReservationId: $locked->id,
                forAdvanceBooking: true,
            );

            $locked->update([
                'status' => ReservationStatus::Approved->value,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            return $locked->fresh(['borrower', 'items.asset', 'items.assetUnit']);
        });
    }
}
