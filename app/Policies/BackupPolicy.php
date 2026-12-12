<?php

namespace App\Policies;

use App\Models\User;

/**
 * Backup dan restore adalah operasi administratif yang menyentuh seluruh data.
 * Tidak ada role client/vendor yang boleh mengaksesnya.
 */
class BackupPolicy
{
    public function manage(User $user): bool
    {
        return $user->isAdmin();
    }

    public function viewAny(User $user): bool
    {
        return $this->manage($user);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function download(User $user): bool
    {
        return $this->manage($user);
    }

    public function verify(User $user): bool
    {
        return $this->manage($user);
    }

    public function restore(User $user): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user): bool
    {
        return $this->manage($user);
    }
}
