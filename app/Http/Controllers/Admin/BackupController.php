<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BackupException;
use App\Exceptions\BackupRestoreCriticalException;
use App\Http\Controllers\Controller;
use App\Http\Requests\BackupRestoreRequest;
use App\Http\Requests\BackupUploadRequest;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(
        private readonly BackupService $backups,
    ) {}

    public function index(): View
    {
        $this->authorize('manage-backups');

        return view('admin.backups.index', [
            'backups' => $this->backups->list(),
            'maxUploadMb' => max(1, (int) config('backup.max_upload_mb', 200)),
            'retentionDays' => max(1, (int) config('backup.retention_days', 30)),
            'preRestoreEnabled' => (bool) config('backup.pre_restore', true),
        ]);
    }

    public function store(): RedirectResponse
    {
        $this->authorize('manage-backups');

        try {
            $result = $this->backups->create();
        } catch (BackupException $exception) {
            return redirect()
                ->route('admin.backups.index')
                ->with('error', 'Backup gagal dibuat: '.$exception->getMessage());
        }

        return redirect()
            ->route('admin.backups.index')
            ->with(
                'success',
                sprintf(
                    'Backup berhasil dibuat: %s (%s). %s backup lama dibersihkan sesuai retensi.',
                    $result['name'],
                    $this->formatBytes($result['size']),
                    $result['pruned']
                )
            );
    }

    public function download(string $file): BinaryFileResponse|RedirectResponse
    {
        $this->authorize('manage-backups');

        try {
            $path = $this->backups->resolveBackupFile($file);
            $this->backups->verify($path);
        } catch (BackupException $exception) {
            return redirect()
                ->route('admin.backups.index')
                ->with('error', 'File tidak dapat diunduh: '.$exception->getMessage());
        }

        return response()->download($path, basename($path), [
            'Content-Type' => str_ends_with(strtolower($path), '.zip') ? 'application/zip' : 'application/sql',
        ]);
    }

    public function verify(string $file): RedirectResponse
    {
        $this->authorize('manage-backups');

        try {
            $result = $this->backups->verify($this->backups->resolveBackupFile($file));
        } catch (BackupException $exception) {
            return redirect()
                ->route('admin.backups.index')
                ->with('error', 'Verifikasi gagal: '.$exception->getMessage());
        }

        $details = $result['type'] === 'zip'
            ? ' ('.$result['tables'].' tabel, SHA-256 cocok)'
            : ' (SHA-256: '.substr($result['sha256'], 0, 12).'…)';

        return redirect()
            ->route('admin.backups.index')
            ->with('success', 'Backup '.$result['name'].' valid'.$details.'.');
    }

    public function destroy(string $file): RedirectResponse
    {
        $this->authorize('manage-backups');

        try {
            $this->backups->delete($file);
        } catch (BackupException $exception) {
            return redirect()
                ->route('admin.backups.index')
                ->with('error', 'Backup tidak dapat dihapus: '.$exception->getMessage());
        }

        return redirect()
            ->route('admin.backups.index')
            ->with('success', 'Backup '.$file.' berhasil dihapus.');
    }

    public function upload(BackupUploadRequest $request): RedirectResponse
    {
        try {
            $upload = $this->backups->storeIncoming($request->file('backup'));
        } catch (BackupException $exception) {
            return redirect()
                ->route('admin.backups.index')
                ->with('error', 'Upload ditolak: '.$exception->getMessage());
        }

        return redirect()
            ->route('admin.backups.upload.preview', ['token' => $upload['token']])
            ->with('backup_upload_name', $upload['name'])
            ->with('success', 'File backup berhasil diunggah. Periksa pratinjau sebelum restore.');
    }

    public function restorePreview(string $file): View|RedirectResponse
    {
        $this->authorize('manage-backups');

        try {
            $path = $this->backups->resolveBackupFile($file);
            $preview = $this->backups->verify($path);
        } catch (BackupException $exception) {
            return redirect()
                ->route('admin.backups.index')
                ->with('error', 'Restore tidak dapat dimulai: '.$exception->getMessage());
        }

        return $this->renderRestorePreview($preview, 'server', $file);
    }

    public function uploadPreview(string $token): View|RedirectResponse
    {
        $this->authorize('manage-backups');

        try {
            $path = $this->backups->resolveIncoming($token);
            $preview = $this->backups->verify($path);
        } catch (BackupException $exception) {
            return redirect()
                ->route('admin.backups.index')
                ->with('error', 'Restore tidak dapat dimulai: '.$exception->getMessage());
        }

        return $this->renderRestorePreview(
            $preview,
            'upload',
            $token,
            (string) session('backup_upload_name', 'ZIP dari komputer')
        );
    }

    public function destroyIncoming(string $token): RedirectResponse
    {
        $this->authorize('manage-backups');

        try {
            $this->backups->deleteIncoming($token);
        } catch (BackupException $exception) {
            return redirect()
                ->route('admin.backups.index')
                ->with('error', 'File upload tidak dapat dihapus: '.$exception->getMessage());
        }

        return redirect()
            ->route('admin.backups.index')
            ->with('success', 'File upload sementara berhasil dihapus.');
    }

    public function restore(BackupRestoreRequest $request): RedirectResponse|Response
    {
        $data = $request->validated();
        $critical = false;

        try {
            $path = $data['source'] === 'upload'
                ? $this->backups->resolveIncoming((string) $data['token'])
                : $this->backups->resolveBackupFile((string) $data['file']);

            $actor = $request->user();
            $result = $this->backups->restore($path, $actor instanceof User ? $actor : null);

            return redirect()
                ->route('admin.backups.index')
                ->with('success', $this->restoreMessage($result));
        } catch (BackupRestoreCriticalException $exception) {
            $critical = true;

            return response()->view('admin.backups.critical', [
                'message' => $exception->getMessage(),
            ], 500);
        } catch (BackupException $exception) {
            return redirect()
                ->route('admin.backups.index')
                ->with('error', $exception->getMessage());
        } finally {
            if ($data['source'] === 'upload' && ! $critical) {
                try {
                    $this->backups->deleteIncoming((string) $data['token']);
                } catch (BackupException $exception) {
                    Log::warning('backup.incoming_cleanup_failed', [
                        'token' => $data['token'],
                        'error' => $exception->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $preview
     */
    private function renderRestorePreview(
        array $preview,
        string $source,
        string $reference,
        ?string $label = null
    ): View {
        return view('admin.backups.restore', [
            'preview' => $preview,
            'source' => $source,
            'reference' => $reference,
            'label' => $label ?? (string) $preview['name'],
            'confirmationPhrase' => BackupRestoreRequest::CONFIRMATION_PHRASE,
            'preRestoreEnabled' => (bool) config('backup.pre_restore', true),
        ]);
    }

    /**
     * @param  array{file: string, pre_restore: string|null, type: string, database: string|null, health: bool, duration_seconds: int}  $result
     */
    private function restoreMessage(array $result): string
    {
        $preRestore = $result['pre_restore']
            ? ' Backup pengaman: '.$result['pre_restore'].'.'
            : '';

        $health = $result['health']
            ? ''
            : ' Health check database belum normal; periksa log aplikasi.';

        return sprintf(
            'Restore selesai dari %s dalam %d detik.%s%s',
            $result['file'],
            $result['duration_seconds'],
            $preRestore,
            $health
        );
    }

    private function formatBytes(int $bytes): string
    {
        return $bytes >= 1024 * 1024
            ? number_format($bytes / (1024 * 1024), 1, ',', '.').' MB'
            : number_format($bytes / 1024, 0, ',', '.').' KB';
    }
}
