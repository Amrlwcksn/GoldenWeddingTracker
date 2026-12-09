<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Throwable;

class RestoreDatabase extends Command
{
    /** @var string */
    protected $signature = 'gwt:db:restore {file : Nama file atau path backup di dalam direktori backup} {--force : Lewati konfirmasi (untuk otomasi/UAT)}';

    /** @var string */
    protected $description = 'Memulihkan database MySQL dari file backup yang sudah divalidasi.';

    public function handle(): int
    {
        /** @var array<string, mixed> $database */
        $database = config('backup.database', []);

        if (($database['driver'] ?? null) !== 'mysql') {
            $this->error('Restore otomatis hanya mendukung koneksi mysql.');

            return self::FAILURE;
        }

        $path = $this->resolveBackupPath((string) $this->argument('file'));

        if ($path === null) {
            $this->error('File backup tidak ditemukan atau berada di luar direktori backup.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Restore akan menimpa database saat ini. Lanjutkan?', false)) {
            $this->warn('Restore dibatalkan.');

            return self::SUCCESS;
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            $this->error('File backup tidak dapat dibaca.');

            return self::FAILURE;
        }

        $command = [
            'mysql',
            '--host='.(string) $database['host'],
            '--port='.(string) $database['port'],
            '--user='.(string) $database['username'],
            (string) $database['name'],
        ];

        try {
            $result = Process::forever()
                ->env(['MYSQL_PWD' => (string) $database['password']])
                ->input($handle)
                ->run($command);
        } catch (Throwable $exception) {
            Log::error('restore.process_failed', ['error' => $exception->getMessage()]);
            $this->error('Restore gagal: '.$exception->getMessage());

            return self::FAILURE;
        } finally {
            fclose($handle);
        }

        if ($result->failed()) {
            Log::error('restore.failed', ['file' => basename($path), 'error' => $result->errorOutput()]);
            $this->error('Restore gagal: '.trim($result->errorOutput()));

            return self::FAILURE;
        }

        Log::info('restore.completed', ['file' => basename($path)]);
        $this->info('Restore berhasil dari '.basename($path));

        return self::SUCCESS;
    }

    private function resolveBackupPath(string $file): ?string
    {
        $directory = (string) config('backup.directory');
        $candidates = [$file];

        if (! str_starts_with($file, DIRECTORY_SEPARATOR)) {
            $candidates[] = $directory.DIRECTORY_SEPARATOR.$file;
        }

        $root = realpath($directory);

        if ($root === false) {
            return null;
        }

        foreach ($candidates as $candidate) {
            $resolved = realpath($candidate);

            if ($resolved !== false
                && is_file($resolved)
                && str_starts_with($resolved, $root.DIRECTORY_SEPARATOR)) {
                return $resolved;
            }
        }

        return null;
    }
}
