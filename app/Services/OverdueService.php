<?php

namespace App\Services;

use App\Enums\BookingStatusName;
use App\Models\ProjectVendor;
use App\Support\Lookup;
use Illuminate\Database\Eloquent\Collection;

final class OverdueService
{
    public function isOverdue(ProjectVendor $assignment, ?float $progress = null): bool
    {
        $status = Lookup::statusName('booking_statuses', (int) $assignment->status_booking_id);
        $current = $progress ?? (float) $assignment->progress_terkini;

        return (bool) $assignment->target_selesai
            && $assignment->target_selesai->isBefore(today())
            && bccomp(number_format($current, 2, '.', ''), '100', 2) < 0
            && ! in_array($status, [
                BookingStatusName::Cancelled->value,
                BookingStatusName::Completed->value,
            ], true);
    }

    /**
     * @return Collection<int, ProjectVendor>
     */
    public function assignments(int $limit = 20): Collection
    {
        return ProjectVendor::query()
            ->with(['project.client', 'vendor', 'vendorService', 'bookingStatus'])
            ->whereNotNull('target_selesai')
            ->whereDate('target_selesai', '<', today()->toDateString())
            ->where('progress_terkini', '<', 100)
            ->whereHas('bookingStatus', function ($query) {
                $query->whereNotIn('nama_status', [
                    BookingStatusName::Cancelled->value,
                    BookingStatusName::Completed->value,
                ]);
            })
            ->orderBy('target_selesai')
            ->limit(max(1, $limit))
            ->get();
    }

    public function count(): int
    {
        return ProjectVendor::query()
            ->whereNotNull('target_selesai')
            ->whereDate('target_selesai', '<', today()->toDateString())
            ->where('progress_terkini', '<', 100)
            ->whereHas('bookingStatus', function ($query) {
                $query->whereNotIn('nama_status', [
                    BookingStatusName::Cancelled->value,
                    BookingStatusName::Completed->value,
                ]);
            })
            ->count();
    }
}
