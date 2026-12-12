<?php

namespace App\Console\Commands;

use App\Exceptions\BackupException;
use App\Exceptions\BackupRestoreCriticalException;
use App\Services\BackupService;
use Illuminate\Console\Command;
use Throwable;

class RestoreDatabase extends Command
{
    /** @var string */
    protected $signature = 'gwt:db:restore {file : Nama file backup di direktori backup atau path lengkapnya} {--force : Lewati konfirmasi (untuk otomasi/UAT)}';

    /** @var string */
    protected $description = 'Memulihkan database + file privat dari paket backup, dengan backup pengaman dan rollback otomatis.';

    public function __construct(private readonly BackupService $backups)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $path = $this->resolvePath((string) $this->argument('file'));
            $this->backups->verify($path, allowExternal: true);
        } catch (BackupException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (Throwable $exception) {
            $this->error('File backup tidak valid: '.$exception->getMessage());

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm(
            'Restore akan menimpa database dan file privat saat ini. Backup pengaman akan dibuat otomatis. Lanjutkan?',
            false
        )) {
            $this->warn('Restore dibatalkan.');

            return self::SUCCESS;
        }

        try {
            $result = $this->backups->restore($path, null, allowExternal: true);
        } catch (BackupRestoreCriticalException $exception) {
            $this->error($exception->getMessage());
            $this->warn('Aplikasi TETAP dalam maintenance mode. Jalankan `php artisan up` hanya setelah pemulihan manual berhasil.');

            return self::FAILURE;
        } catch (BackupException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (Throwable $exception) {
            $this->error('Restore gagal: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Restore berhasil dari %s dalam %d detik.',
            $result['file'],
            $result['duration_seconds']
        ));

        if ($result['pre_restore']) {
            $this->line('  Backup pengaman: '.$result['pre_restore']);
        }

        if (! $result['health']) {
            $this->warn('Health check database belum normal; periksa log aplikasi.');
        }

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
