<?php

namespace App\Services;

use App\Enums\BookingStatusName;
use App\Enums\WorkStatusName;
use App\Models\ProjectVendor;
use App\Models\User;
use App\Models\VendorProgressUpdate;
use App\Models\VendorUpdateMedia;
use App\Support\Lookup;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Catat update progres, jaga konsistensi cache assignment, dan simpan media privat.
 */
class ProgressService
{
    private const MAX_FILES = 10;

    private const MAX_FILE_SIZE = 20 * 1024 * 1024;

    /** @var list<string> */
    private array $mediaErrors = [];

    public function __construct(
        private readonly ProjectStatusService $projectStatus,
        private readonly ClientStateBuilder $clientState
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $files
     */
    public function record(ProjectVendor $assignment, array $data, User $actor, array $files = []): VendorProgressUpdate
    {
        $this->resetMediaErrors();
        $files = $this->resolveFiles($files, $data);
        $this->assertFiles($files);

        $clientId = (int) ($assignment->project?->client_id ?? 0);

        $update = DB::transaction(function () use ($assignment, $data, $actor) {
            $fresh = ProjectVendor::whereKey($assignment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $old = (string) $fresh->progress_terkini;
            $new = (string) $data['progress_baru'];
            $this->assertUpdateRules($new, $old, $data);

            $update = VendorProgressUpdate::create([
                'project_vendor_id' => $fresh->id_project_vendor,
                'created_by' => $actor->id_user,
                'updated_by' => $actor->id_user,
                'judul_update' => $data['judul_update'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'progress_lama' => $old,
                'progress_baru' => $new,
                'status_pekerjaan_id' => Lookup::statusId(
                    'work_statuses',
                    $this->workStatus($data)->value
                ),
                'is_visible' => $this->isVisible($data),
                'catatan_internal' => $data['catatan_internal'] ?? null,
            ]);

            $fresh->update([
                'progress_terkini' => $new,
                'updated_by' => $actor->id_user,
            ]);

            $this->syncCompletion($fresh, $new, $actor);
            $this->projectStatus->recalculate($fresh->project);

            return $update;
        });

        if ($clientId > 0) {
            $this->clientState->invalidate($clientId);
        }

        $this->storeMedia($update, $files, $actor);

        return $update->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $files
     */
    public function update(VendorProgressUpdate $update, array $data, User $actor, array $files = []): VendorProgressUpdate
    {
        $this->resetMediaErrors();
        $files = $this->resolveFiles($files, $data);
        $this->assertFiles($files);

        $clientId = 0;

        $updated = DB::transaction(function () use ($update, $data, $actor, &$clientId) {
            $fresh = VendorProgressUpdate::whereKey($update->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $assignment = ProjectVendor::whereKey($fresh->project_vendor_id)
                ->lockForUpdate()
                ->firstOrFail();

            $clientId = (int) ($assignment->project?->client_id ?? 0);

            $latest = $assignment->progressUpdates()
                ->orderByDesc('created_at')
                ->orderByDesc('id_update')
                ->first();

            $isLatest = $latest && (int) $latest->id_update === (int) $fresh->id_update;
            $old = (string) ($fresh->progress_lama ?? '0.00');
            $new = (string) ($data['progress_baru'] ?? $fresh->progress_baru);

            if (! $isLatest && bccomp($new, (string) $fresh->progress_baru, 2) !== 0) {
                throw ValidationException::withMessages([
                    'progress_baru' => 'Nilai progres hanya dapat diubah pada update terbaru.',
                ]);
            }

            if ($isLatest) {
                $this->assertUpdateRules($new, $old, $data);
            } else {
                $this->assertVisibilityReason($data);
            }

            $fresh->update([
                'judul_update' => $data['judul_update'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'progress_baru' => $new,
                'status_pekerjaan_id' => Lookup::statusId(
                    'work_statuses',
                    $this->workStatus($data)->value
                ),
                'is_visible' => $this->isVisible($data),
                'catatan_internal' => $data['catatan_internal'] ?? null,
                'updated_by' => $actor->id_user,
            ]);

            if ($isLatest) {
                $assignment->update([
                    'progress_terkini' => $new,
                    'updated_by' => $actor->id_user,
                ]);

                $this->syncCompletion($assignment, $new, $actor);
                $this->projectStatus->recalculate($assignment->project);
            }

            return $fresh;
        });

        if ($clientId > 0) {
            $this->clientState->invalidate($clientId);
        }

        $this->storeMedia($updated, $files, $actor);

        return $updated->refresh();
    }

    public function delete(VendorProgressUpdate $update, User $actor): void
    {
        $clientId = 0;

        DB::transaction(function () use ($update, $actor, &$clientId) {
            $fresh = VendorProgressUpdate::whereKey($update->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $assignment = ProjectVendor::whereKey($fresh->project_vendor_id)
                ->lockForUpdate()
                ->firstOrFail();

            $clientId = (int) ($assignment->project?->client_id ?? 0);

            $latest = $assignment->progressUpdates()
                ->orderByDesc('created_at')
                ->orderByDesc('id_update')
                ->first();

            $isLatest = $latest && (int) $latest->id_update === (int) $fresh->id_update;

            $fresh->update(['updated_by' => $actor->id_user]);
            $fresh->media()->get()->each(fn ($media) => $media->delete());
            $fresh->delete();

            if (! $isLatest) {
                return;
            }

            $previous = $assignment->progressUpdates()
                ->orderByDesc('created_at')
                ->orderByDesc('id_update')
                ->first();

            $assignment->update([
                'progress_terkini' => $previous ? (string) $previous->progress_baru : '0.00',
                'updated_by' => $actor->id_user,
            ]);

            $this->projectStatus->recalculate($assignment->project);
        });

        if ($clientId > 0) {
            $this->clientState->invalidate($clientId);
        }
    }

    /**
     * @return list<string>
     */
    public function mediaErrors(): array
    {
        return $this->mediaErrors;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertUpdateRules(string $new, string $old, array $data): void
    {
        if (bccomp($new, '0', 2) < 0 || bccomp($new, '100', 2) > 0) {
            throw ValidationException::withMessages([
                'progress_baru' => 'Progress harus 0–100.',
            ]);
        }

        if (bccomp($new, $old, 2) < 0) {
            $isRevisi = $this->workStatus($data) === WorkStatusName::Revisi;

            if (! $isRevisi || blank($data['catatan_internal'] ?? null)) {
                throw ValidationException::withMessages([
                    'progress_baru' => 'Progress menurun hanya boleh dengan status revisi dan alasan.',
                ]);
            }
        }

        $this->assertVisibilityReason($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertVisibilityReason(array $data): void
    {
        if (! $this->isVisible($data) && blank($data['catatan_internal'] ?? null)) {
            throw ValidationException::withMessages([
                'catatan_internal' => 'Alasan wajib diisi saat menyembunyikan update dari client.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function workStatus(array $data): WorkStatusName
    {
        $status = WorkStatusName::tryFrom((string) ($data['status_pekerjaan'] ?? ''));

        if (! $status) {
            throw ValidationException::withMessages([
                'status_pekerjaan' => 'Status pekerjaan tidak valid.',
            ]);
        }

        return $status;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function isVisible(array $data): bool
    {
        if (! array_key_exists('is_visible', $data)) {
            return true;
        }

        return filter_var($data['is_visible'], FILTER_VALIDATE_BOOLEAN);
    }

    private function syncCompletion(ProjectVendor $assignment, string $progress, User $actor): void
    {
        if (bccomp($progress, '100', 2) < 0) {
            return;
        }

        $status = Lookup::statusName('booking_statuses', (int) $assignment->status_booking_id);

        if (in_array($status, [
            BookingStatusName::Cancelled->value,
            BookingStatusName::Completed->value,
        ], true)) {
            return;
        }

        $assignment->update([
            'status_booking_id' => Lookup::statusId('booking_statuses', BookingStatusName::Completed->value),
            'updated_by' => $actor->id_user,
        ]);
    }

    /**
     * Controller mengirim file lewat argumen terpisah; pemanggil service lain
     * boleh mengirimnya melalui key `media` pada data.
     *
     * @param  array<int, UploadedFile>  $files
     * @param  array<string, mixed>  $data
     * @return array<int, UploadedFile>
     */
    private function resolveFiles(array $files, array $data): array
    {
        if ($files !== []) {
            return $files;
        }

        $fromData = $data['media'] ?? [];

        return is_array($fromData) ? array_values($fromData) : [];
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    private function assertFiles(array $files): void
    {
        if (count($files) > self::MAX_FILES) {
            throw ValidationException::withMessages([
                'media' => 'Maksimal 10 file per update.',
            ]);
        }

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                throw ValidationException::withMessages([
                    'media' => 'Salah satu file tidak valid.',
                ]);
            }

            if ($file->getSize() > self::MAX_FILE_SIZE) {
                throw ValidationException::withMessages([
                    'media' => 'Ukuran setiap file maksimal 20 MB.',
                ]);
            }
        }
    }

    /**
     * Media disimpan setelah update/commit. Jika storage gagal, update tetap ada
     * dan kegagalan dicatat agar controller dapat melaporkannya ke Admin.
     *
     * @param  array<int, UploadedFile>  $files
     */
    private function storeMedia(VendorProgressUpdate $update, array $files, User $actor): void
    {
        foreach ($files as $file) {
            $path = null;

            try {
                $extension = $this->extensionFor($file);
                $directory = sprintf(
                    'media/%d/%d/%d',
                    (int) $update->projectVendor->project_id,
                    (int) $update->project_vendor_id,
                    (int) $update->id_update
                );

                $path = $file->storeAs($directory, Str::random(40).'.'.$extension, 'local');

                if (! $path) {
                    throw new \RuntimeException('Gagal menyimpan file media.');
                }

                VendorUpdateMedia::create([
                    'update_id' => $update->id_update,
                    'uploaded_by' => $actor->id_user,
                    'nama_file' => $this->safeFileName($file->getClientOriginalName()),
                    'path_file' => $path,
                    'tipe_file' => $file->getMimeType() ?: 'application/octet-stream',
                    'ukuran_file' => $file->getSize(),
                    'keterangan' => null,
                ]);
            } catch (Throwable $exception) {
                if ($path) {
                    Storage::disk('local')->delete($path);
                }

                report($exception);
                $this->mediaErrors[] = 'Sebagian media gagal disimpan: '.$this->safeFileName($file->getClientOriginalName());
            }
        }
    }

    private function extensionFor(UploadedFile $file): string
    {
        // Gunakan MIME hasil deteksi server (bukan header client) agar ekstensi
        // file tidak bisa dipalsukan lewat Content-Type request.
        return match ($file->getMimeType()) {
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/png', 'image/x-png' => 'png',
            'image/webp' => 'webp',
            'video/mp4' => 'mp4',
            default => 'bin',
        };
    }

    private function safeFileName(string $name): string
    {
        $name = str_replace('\\', '/', $name);

        return Str::of(basename($name))
            ->replace(["\r", "\n"], '')
            ->limit(255)
            ->value();
    }

    private function resetMediaErrors(): void
    {
        $this->mediaErrors = [];
    }
}
