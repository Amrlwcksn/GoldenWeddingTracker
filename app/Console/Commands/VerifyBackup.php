<?php

namespace App\Console\Commands;

use App\Exceptions\BackupException;
use App\Services\BackupService;
use Illuminate\Console\Command;
use Throwable;

class VerifyBackup extends Command
{
    /** @var string */
    protected $signature = 'gwt:db:verify {file : Nama file backup di direktori backup atau path lengkapnya}';

    /** @var string */
    protected $description = 'Memeriksa integritas file backup (checksum, manifest, dan keamanan isi ZIP).';

    public function __construct(private readonly BackupService $backups)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $path = $this->resolvePath((string) $this->argument('file'));
            $result = $this->backups->verify($path, allowExternal: true);
        } catch (BackupException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (Throwable $exception) {
            $this->error('Verifikasi gagal: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->line('  File      : '.$result['name']);
        $this->line('  Jenis     : '.strtoupper($result['type']));
        $this->line('  Ukuran    : '.number_format($result['size'], 0, ',', '.').' byte');
        $this->line('  SHA-256   : '.$result['sha256']);
        $this->line('  Sidecar   : '.($result['sidecar'] ? 'tersedia' : 'tidak ada (diverifikasi dari manifest)'));

        if ($result['type'] === 'zip') {
            $this->line('  Dibuat    : '.($result['created_at'] ?? '—'));
            $this->line('  Tabel     : '.$result['tables']);
            $this->line('  File      : '.collect($result['files'])->map(
                fn ($count, $group) => $group.'='.$count
            )->implode(', '));
        }

        $this->info('Backup valid.');

        return self::SUCCESS;
    }

    private function resolvePath(string $file): string
    {
        if ($file === '') {
            throw new BackupException('Nama file backup wajib diisi.');
        }

        if (str_contains($file, DIRECTORY_SEPARATOR) || str_starts_with($file, '~')) {
            $expanded = str_starts_with($file, '~')
                ? str_replace('~', (string) getenv('HOME'), $file)
                : $file;

            return $expanded;
        }

        return $this->backups->resolveBackupFile($file);
    }
}
