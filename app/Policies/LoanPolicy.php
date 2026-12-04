<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Loan;
use App\Models\User;

class LoanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('loans.view');
    }

    public function view(User $user, Loan $loan): bool
    {
        if ($user->can('loans.view')) {
            return true;
        }

        return $user->can('loans.view_own')
            && $loan->borrower?->user_id !== null
            && $loan->borrower->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can('loans.process');
    }

    public function checkin(User $user, Loan $loan): bool
    {
        return $user->can('loans.process');
    }

    public function renew(User $user, Loan $loan): bool
    {
        return $user->can('loans.process');
    }

    public function manageDeposit(User $user, Loan $loan): bool
    {
        return $user->can('loans.process');
    }

    public function downloadBast(User $user, Loan $loan): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Operator->value])) {
            return true;
        }

        return $user->can('loans.bast_download')
            && $loan->borrower?->user_id !== null
            && $loan->borrower->user_id === $user->id;
    }

    public function viewPrivateFile(User $user, Loan $loan): bool
    {
        if ($user->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::Operator->value,
            UserRole::Auditor->value,
        ])) {
            return true;
        }

        return $loan->borrower?->user_id !== null
            && $loan->borrower->user_id === $user->id;
    }
}
