<?php

namespace App\Services;

use App\Models\Project;
use App\Support\Lookup;

/**
 * Hitung ulang status project dari assignment aktif.
 *
 * Status selesai/dibatalkan yang ditetapkan Admin tidak ditimpa otomatis.
 */
final class ProjectStatusService
{
    public function recalculate(Project $project): void
    {
        $cancelled = Lookup::statusId('booking_statuses', 'cancelled');
        $confirmed = Lookup::statusId('booking_statuses', 'confirmed');
        $current = $project->status?->nama_status;

        if (in_array($current, ['selesai', 'dibatalkan'], true)) {
            return;
        }

        $assignments = $project->projectVendors()
            ->whereNull('deleted_at')
            ->get()
            ->reject(fn ($assignment) => (int) $assignment->status_booking_id === $cancelled);

        if ($assignments->isEmpty()) {
            return;
        }

        $allDone = $assignments->every(fn ($assignment) => (float) $assignment->progress_terkini >= 100);
        $anyProgress = $assignments->contains(fn ($assignment) => (float) $assignment->progress_terkini > 0);
        $anyConfirmed = $assignments->contains(fn ($assignment) => (int) $assignment->status_booking_id === $confirmed);

        $target = match (true) {
            $allDone => 'selesai',
            $anyProgress => 'berjalan',
            $anyConfirmed => 'planning',
            default => 'draft',
        };

        if ($target === $current) {
            return;
        }

        $project->update([
            'status_id' => Lookup::statusId('project_statuses', $target),
        ]);
    }
}
