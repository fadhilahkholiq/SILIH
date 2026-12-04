<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Borrower;
use App\Models\User;

class BorrowerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::Operator->value,
            UserRole::Auditor->value,
        ]);
    }

    public function view(User $user, Borrower $borrower): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('loans.process');
    }

    public function update(User $user, Borrower $borrower): bool
    {
        return $user->can('loans.process');
    }

    public function delete(User $user, Borrower $borrower): bool
    {
        return $user->can('loans.process');
    }
}
