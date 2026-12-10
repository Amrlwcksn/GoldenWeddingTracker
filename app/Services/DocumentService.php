<?php

namespace App\Services;

use App\Models\ProjectVendor;
use App\Models\ProjectVendorDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Upload, versioning, arsip, dan restorasi dokumen assignment.
 */
class DocumentService
{
    private const MAX_FILE_SIZE = 10 * 1024 * 1024;

    public function __construct(private readonly ClientStateBuilder $clientState) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function upload(
        ProjectVendor $assignment,
        array $data,
        User $actor,
        UploadedFile $file
    ): ProjectVendorDocument {
        $this->assertFile($file);

        $document = DB::transaction(function () use ($assignment, $data, $actor, $file) {
            $fresh = ProjectVendor::whereKey($assignment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $jenisId = (int) ($data['jenis_dokumen_id'] ?? 0);
            $nomor = trim((string) ($data['nomor_dokumen'] ?? ''));
            $group = $this->versionGroup($fresh, $jenisId, $nomor);

            $versi = 1;
            if ($group !== null) {
                $versi = (int) ($group->max('versi') ?? 0) + 1;
                $group->each(function (ProjectVendorDocument $old) {
                    $old->update(['is_latest' => false]);
                });
            }

            $stored = $this->storeFile($fresh, $file);

            try {
                return ProjectVendorDocument::create([
                    'project_vendor_id' => $fresh->id_project_vendor,
                    'uploaded_by' => $actor->id_user,
                    'jenis_dokumen_id' => $jenisId,
                    'nomor_dokumen' => $nomor !== '' ? $nomor : null,
                    'tanggal_dokumen' => $data['tanggal_dokumen'] ?? null,
                    'nama_file' => $this->safeFileName($file->getClientOriginalName()),
                    'path_file' => $stored,
                    'tipe_file' => $file->getMimeType() ?: 'application/octet-stream',
                    'ukuran_file' => $file->getSize(),
                    'keterangan' => $data['keterangan'] ?? null,
                    'is_visible_to_client' => $this->boolean($data['is_visible_to_client'] ?? true),
                    'versi' => $versi,
                    'is_latest' => true,
                ]);
            } catch (Throwable $exception) {
                Storage::disk('local')->delete($stored);

                throw $exception;
            }
        });

        $this->invalidateClient($assignment);

        return $document;
    }

    /**
     * Metadata yang boleh diubah: tanggal, keterangan, dan visibilitas.
     * Jenis, nomor, versi, dan file sengaja tidak diubah agar histori versi tetap valid.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateMetadata(ProjectVendorDocument $document, array $data): ProjectVendorDocument
    {
        $document->update([
            'tanggal_dokumen' => $data['tanggal_dokumen'] ?? null,
            'keterangan' => $data['keterangan'] ?? null,
            'is_visible_to_client' => $this->boolean($data['is_visible_to_client'] ?? true),
        ]);

        $this->invalidateClient($document->projectVendor);

        return $document->refresh();
    }

    public function archive(ProjectVendorDocument $document): void
    {
        DB::transaction(function () use ($document) {
            $fresh = ProjectVendorDocument::whereKey($document->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $fresh->delete();
            $this->recalculateLatest($fresh->project_vendor_id, (int) $fresh->jenis_dokumen_id, $fresh->nomor_dokumen);
        });

        $this->invalidateClient($document->projectVendor);
    }

    public function restore(ProjectVendorDocument $document): void
    {
        DB::transaction(function () use ($document) {
            $fresh = ProjectVendorDocument::withTrashed()
                ->whereKey($document->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $fresh->restore();
            $this->recalculateLatest($fresh->project_vendor_id, (int) $fresh->jenis_dokumen_id, $fresh->nomor_dokumen);
        });

        $this->invalidateClient($document->projectVendor);
    }

    private function versionGroup(ProjectVendor $assignment, int $jenisId, string $nomor): ?Collection
    {
        if ($nomor === '') {
            return null;
        }

        return ProjectVendorDocument::withTrashed()
            ->where('project_vendor_id', $assignment->id_project_vendor)
            ->where('jenis_dokumen_id', $jenisId)
            ->where('nomor_dokumen', $nomor)
            ->get();
    }

    private function recalculateLatest(int $assignmentId, int $jenisId, ?string $nomor): void
    {
        $query = ProjectVendorDocument::withTrashed()
            ->where('project_vendor_id', $assignmentId)
            ->where('jenis_dokumen_id', $jenisId);

        if ($nomor !== null && $nomor !== '') {
            $query->where('nomor_dokumen', $nomor);
        }

        $documents = $query->orderByDesc('versi')->orderByDesc('id_document')->get();

        if ($documents->isEmpty()) {
            return;
        }

        $latest = $documents->first(fn (ProjectVendorDocument $document) => ! $document->trashed());
        $latestId = $latest ? (int) $latest->id_document : null;

        $documents->each(function (ProjectVendorDocument $document) use ($latestId) {
            $shouldBeLatest = $latestId !== null && (int) $document->id_document === $latestId;

            if ((bool) $document->is_latest !== $shouldBeLatest) {
                $document->update(['is_latest' => $shouldBeLatest]);
            }
        });
    }

    private function storeFile(ProjectVendor $assignment, UploadedFile $file): string
    {
        $extension = $this->extensionFor($file);
        $directory = sprintf(
            'documents/%d/%d',
            (int) $assignment->project_id,
            (int) $assignment->id_project_vendor
        );

        $path = $file->storeAs($directory, Str::random(40).'.'.$extension, 'local');

        if (! $path) {
            throw new \RuntimeException('Gagal menyimpan dokumen.');
        }

        return $path;
    }

    private function assertFile(UploadedFile $file): void
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages(['file' => 'File dokumen tidak valid.']);
        }

        if ($file->getSize() > self::MAX_FILE_SIZE) {
            throw ValidationException::withMessages(['file' => 'Ukuran dokumen maksimal 10 MB.']);
        }
    }

    private function extensionFor(UploadedFile $file): string
    {
        // Gunakan MIME hasil deteksi server (bukan header client) agar ekstensi
        // file tidak bisa dipalsukan lewat Content-Type request.
        return match ($file->getMimeType()) {
            'application/pdf', 'application/x-pdf' => 'pdf',
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/png', 'image/x-png' => 'png',
            default => 'bin',
        };
    }

    private function safeFileName(string $name): string
    {
        return Str::of(str_replace('\\', '/', $name))
            ->afterLast('/')
            ->replace(["\r", "\n"], '')
            ->limit(255)
            ->value();
    }

    private function boolean(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    private function invalidateClient(ProjectVendor $assignment): void
    {
        $clientId = (int) ($assignment->project?->client_id ?? 0);

        if ($clientId > 0) {
            $this->clientState->invalidate($clientId);
        }
    }
}
