<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VendorUpdateMedia;

class MediaPolicy
{
    /**
     * Admin boleh mengunduh media assignment mana pun. Client hanya boleh
     * mengunduh media dari update visible pada project miliknya sendiri.
     */
    public function download(User $user, VendorUpdateMedia $media): bool
    {
        $update = $media->progressUpdate;

        if (! $update || $update->trashed()) {
            return false;
        }

        $assignment = $update->projectVendor;

        if (! $assignment || $assignment->trashed()) {
            return false;
        }

        $project = $assignment->project;

        if (! $project || $project->trashed()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isClient()
            && $update->is_visible
            && (int) $user->client?->id_client === (int) $project->client_id;
    }
}
