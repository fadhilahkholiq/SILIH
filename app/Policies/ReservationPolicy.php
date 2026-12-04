<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('reservations.view') || $user->can('reservations.view_own');
    }

    public function view(User $user, Reservation $reservation): bool
    {
        if ($user->can('reservations.view')) {
            return true;
        }

        return $user->can('reservations.view_own')
            && $reservation->borrower?->user_id !== null
            && $reservation->borrower->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can('reservations.create');
    }

    public function cancel(User $user, Reservation $reservation): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Operator->value])) {
            return true;
        }

        return $reservation->borrower?->user_id !== null
            && $reservation->borrower->user_id === $user->id;
    }

    public function approve(User $user, Reservation $reservation): bool
    {
        return $user->can('reservations.approve');
    }

    public function reject(User $user, Reservation $reservation): bool
    {
        return $user->can('reservations.approve');
    }

    public function convert(User $user, Reservation $reservation): bool
    {
        return $user->can('reservations.approve') && $user->can('loans.process');
    }
}
