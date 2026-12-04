<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::Operator->value,
            UserRole::Auditor->value,
        ]) && $user->can('catalog.view');
    }

    public function view(User $user, Category $category): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('catalog.manage');
    }

    public function update(User $user, Category $category): bool
    {
        return $user->can('catalog.manage');
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->can('catalog.manage');
    }
}
