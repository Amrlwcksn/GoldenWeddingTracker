<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\User;
use App\Models\VendorProgressUpdate;

class ProgressPolicy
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
        VendorProgressUpdate $update,
        ProjectVendor $assignment,
        Project $project
    ): bool {
        return $user->isAdmin()
            && (int) $update->project_vendor_id === (int) $assignment->id_project_vendor
            && (int) $assignment->project_id === (int) $project->id_project;
    }

    public function delete(
        User $user,
        VendorProgressUpdate $update,
        ProjectVendor $assignment,
        Project $project
    ): bool {
        return $this->update($user, $update, $assignment, $project);
    }
}
