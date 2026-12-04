<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\User;

class AssetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::Operator->value,
            UserRole::Auditor->value,
        ]) && $user->can('catalog.view');
    }

    public function view(User $user, Asset $asset): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('catalog.manage');
    }

    public function update(User $user, Asset $asset): bool
    {
        return $user->can('catalog.manage');
    }

    public function delete(User $user, Asset $asset): bool
    {
        return $user->can('catalog.manage');
    }

    public function import(User $user): bool
    {
        return $user->can('imports.manage');
    }
}
