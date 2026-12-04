<?php

namespace App\Policies;

use App\Models\LendingPolicy as LendingPolicyModel;
use App\Models\User;

class LendingPolicyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('policies.view');
    }

    public function manage(User $user, ?LendingPolicyModel $policy = null): bool
    {
        return $user->can('policies.manage');
    }
}
