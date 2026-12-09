<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\User;

class AssignmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user, Project $project): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, ProjectVendor $assignment, Project $project): bool
    {
        return $user->isAdmin()
            && (int) $assignment->project_id === (int) $project->id_project;
    }

    public function delete(User $user, ProjectVendor $assignment, Project $project): bool
    {
        return $this->update($user, $assignment, $project);
    }

    public function restore(User $user, ProjectVendor $assignment, Project $project): bool
    {
        return $user->isAdmin()
            && (int) $assignment->project_id === (int) $project->id_project;
    }

    public function forceDelete(User $user, ProjectVendor $assignment, Project $project): bool
    {
        return false;
    }
}
