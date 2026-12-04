<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Waitlist;

class WaitlistPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('waitlist.manage') || $user->can('waitlist.join');
    }

    public function create(User $user): bool
    {
        return $user->can('waitlist.join');
    }

    public function cancel(User $user, Waitlist $waitlist): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Operator->value])) {
            return true;
        }

        return $waitlist->borrower?->user_id !== null
            && $waitlist->borrower->user_id === $user->id;
    }
}
