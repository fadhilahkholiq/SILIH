<?php

namespace App\Actions\Reservations;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelReservation
{
    public function execute(Reservation $reservation): Reservation
    {
        return DB::transaction(function () use ($reservation): Reservation {
            $locked = Reservation::query()->whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [ReservationStatus::Pending, ReservationStatus::Approved], true)) {
                throw ValidationException::withMessages([
                    'reservation' => [__('reservations.cannot_cancel')],
                ]);
            }

            $locked->update([
                'status' => ReservationStatus::Cancelled->value,
            ]);

            return $locked->fresh();
        });
    }
}
