<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\ProjectVendorDocument;
use App\Models\User;

class DocumentPolicy
{
    public function viewAny(User $user, Project $project, ProjectVendor $assignment): bool
    {
        return $user->isAdmin()
            && (int) $assignment->project_id === (int) $project->id_project;
    }

    public function create(User $user, Project $project, ProjectVendor $assignment): bool
    {
        return $this->viewAny($user, $project, $assignment);
    }

    public function update(
        User $user,
        ProjectVendorDocument $document,
        Project $project,
        ProjectVendor $assignment
    ): bool {
        return $user->isAdmin()
            && (int) $document->project_vendor_id === (int) $assignment->id_project_vendor
            && (int) $assignment->project_id === (int) $project->id_project;
    }

    public function delete(
        User $user,
        ProjectVendorDocument $document,
        Project $project,
        ProjectVendor $assignment
    ): bool {
        return $this->update($user, $document, $project, $assignment);
    }

    public function restore(
        User $user,
        ProjectVendorDocument $document,
        Project $project,
        ProjectVendor $assignment
    ): bool {
        return $this->update($user, $document, $project, $assignment);
    }

    /**
     * Admin boleh mengunduh dokumen aktif mana pun. Client hanya boleh mengunduh
     * dokumen visible dari assignment/project miliknya sendiri.
     */
    public function download(User $user, ProjectVendorDocument $document): bool
    {
        if ($document->trashed()) {
            return false;
        }

        $assignment = $document->projectVendor;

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
            && $document->is_visible_to_client
            && (int) $user->client?->id_client === (int) $project->client_id;
    }
}
