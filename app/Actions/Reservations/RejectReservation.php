<?php

namespace App\Actions\Reservations;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RejectReservation
{
    public function execute(Reservation $reservation, User $reviewer, string $reason): Reservation
    {
        return DB::transaction(function () use ($reservation, $reviewer, $reason): Reservation {
            $locked = Reservation::query()->whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ReservationStatus::Pending) {
                throw ValidationException::withMessages([
                    'reservation' => [__('reservations.only_pending_can_review')],
                ]);
            }

            $locked->update([
                'status' => ReservationStatus::Rejected->value,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'rejection_reason' => $reason,
            ]);

            return $locked->fresh();
        });
    }
}
