<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VendorCategory;

class VendorCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, VendorCategory $category): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, VendorCategory $category): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, VendorCategory $category): bool
    {
        return $user->isAdmin();
    }
}
