<?php

namespace App\Policies;

use App\Models\Loan;
use App\Models\RenewalRequest;
use App\Models\User;

class RenewalRequestPolicy
{
    public function createForLoan(User $user, Loan $loan): bool
    {
        return $loan->borrower?->user_id !== null
            && $loan->borrower->user_id === $user->id;
    }

    public function review(User $user, RenewalRequest $renewalRequest): bool
    {
        return $user->can('loans.process');
    }
}
