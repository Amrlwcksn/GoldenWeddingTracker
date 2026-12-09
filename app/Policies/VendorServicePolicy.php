<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VendorService;

class VendorServicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, VendorService $service): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, VendorService $service): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, VendorService $service): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, VendorService $service): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, VendorService $service): bool
    {
        return false;
    }
}
