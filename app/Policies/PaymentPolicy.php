<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\ProjectVendorPayment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user, Project $project, ProjectVendor $assignment): bool
    {
        if ((int) $assignment->project_id !== (int) $project->id_project) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isClient()
            && (int) $user->client?->id_client === (int) $project->client_id;
    }

    public function create(User $user, Project $project, ProjectVendor $assignment): bool
    {
        return $user->isAdmin()
            && (int) $assignment->project_id === (int) $project->id_project;
    }

    public function update(
        User $user,
        ProjectVendorPayment $payment,
        Project $project,
        ProjectVendor $assignment
    ): bool {
        return $user->isAdmin()
            && ! $payment->trashed()
            && (int) $payment->project_vendor_id === (int) $assignment->id_project_vendor
            && (int) $assignment->project_id === (int) $project->id_project;
    }

    public function delete(
        User $user,
        ProjectVendorPayment $payment,
        Project $project,
        ProjectVendor $assignment
    ): bool {
        return $this->update($user, $payment, $project, $assignment);
    }

    public function view(User $user, ProjectVendorPayment $payment): bool
    {
        if ($payment->trashed()) {
            return false;
        }

        $assignment = $payment->projectVendor;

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
            && (int) $user->client?->id_client === (int) $project->client_id;
    }
}
