<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectVendor;
use App\Support\Lookup;
use Illuminate\Support\Collection;

/**
 * Progres yang boleh dilihat client selalu berasal dari update visible.
 *
 * Cache internal project_vendors.progress_terkini sengaja tidak dipakai di sini.
 */
final class ClientProgressService
{
    public function forAssignment(ProjectVendor $assignment): float
    {
        return $this->fromUpdates(
            $assignment->progressUpdates()
                ->where('is_visible', true)
                ->orderByDesc('created_at')
                ->orderByDesc('id_update')
                ->get()
        );
    }

    /**
     * @param  iterable<mixed>  $updates
     */
    public function fromUpdates(iterable $updates): float
    {
        $latest = collect($updates)
            ->sortByDesc(fn ($update) => [
                $update->created_at?->getTimestamp() ?? 0,
                (int) $update->getKey(),
            ])
            ->firstWhere('is_visible', true);

        return $latest ? round((float) $latest->progress_baru, 2) : 0.0;
    }

    /**
     * Rata-rata progres visible dari assignment yang tidak dibatalkan.
     *
     * @param  iterable<ProjectVendor>  $assignments
     */
    public function forAssignments(iterable $assignments): float
    {
        $active = collect($assignments)->reject(function (ProjectVendor $assignment) {
            return Lookup::statusName('booking_statuses', (int) $assignment->status_booking_id) === 'cancelled';
        });

        if ($active->isEmpty()) {
            return 0.0;
        }

        $average = $active->avg(function (ProjectVendor $assignment) {
            return $this->fromUpdates($assignment->progressUpdates);
        });

        return round((float) $average, 2);
    }

    public function forProject(Project $project): float
    {
        return $this->forAssignments(
            $project->projectVendors()->with('progressUpdates')->get()
        );
    }

    /**
     * @param  Collection<int, mixed>  $updates
     * @return Collection<int, mixed>
     */
    public function visibleUpdates(Collection $updates, int $limit = 20): Collection
    {
        return $updates
            ->where('is_visible', true)
            ->sortByDesc(fn ($update) => [
                $update->created_at?->getTimestamp() ?? 0,
                (int) $update->getKey(),
            ])
            ->take(max(1, $limit))
            ->values();
    }
}
