<?php

namespace App\Console\Commands;

use App\Models\ProjectVendorDocument;
use App\Models\VendorUpdateMedia;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PruneSoftDeletedFiles extends Command
{
    /** @var string */
    protected $signature = 'gwt:files:prune {--force : Benar-benar hapus file; tanpa ini hanya simulasi}';

    /** @var string */
    protected $description = 'Membersihkan file privat yang barisnya sudah di-soft-delete lebih dari batas retensi.';

    public function handle(): int
    {
        $cutoff = now()->subDays((int) config('gwt.retention.soft_deleted_file_days', 30));
        $force = (bool) $this->option('force');

        $paths = ProjectVendorDocument::onlyTrashed()
            ->whereNotNull('path_file')
            ->where('deleted_at', '<=', $cutoff)
            ->pluck('path_file')
            ->merge(
                VendorUpdateMedia::onlyTrashed()
                    ->whereNotNull('path_file')
                    ->where('deleted_at', '<=', $cutoff)
                    ->pluck('path_file')
            )
            ->filter(fn ($path) => is_string($path) && $path !== '')
            ->unique()
            ->values();

        $deleted = 0;
        $missing = 0;

        foreach ($paths as $path) {
            if (! Storage::disk('local')->exists($path)) {
                $missing++;

                continue;
            }

            if ($force) {
                Storage::disk('local')->delete($path);
            }

            $deleted++;
        }

        Log::info('retention.files_pruned', [
            'dry_run' => ! $force,
            'deleted' => $deleted,
            'missing' => $missing,
        ]);

        $this->info(sprintf(
            '%s: %s file%s, %s tidak ditemukan. Baris database tidak dihapus.',
            $force ? 'Selesai' : 'Simulasi',
            $deleted,
            $force ? ' dihapus' : ' akan dihapus',
            $missing
        ));

        return self::SUCCESS;
    }
}
