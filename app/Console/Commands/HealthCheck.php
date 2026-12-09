<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

class HealthCheck extends Command
{
    /** @var string */
    protected $signature = 'gwt:health';

    /** @var string */
    protected $description = 'Memeriksa koneksi database, storage, cache, dan konfigurasi minimum aplikasi.';

    public function handle(): int
    {
        $healthy = true;

        $checks = [
            'database' => fn (): string => $this->checkDatabase(),
            'storage' => fn (): string => $this->checkStorage(),
            'cache' => fn (): string => $this->checkCache(),
            'app_key' => fn (): string => $this->checkAppKey(),
            'backup_directory' => fn (): string => $this->checkBackupDirectory(),
        ];

        foreach ($checks as $name => $check) {
            try {
                $message = $check();
                $this->line(sprintf('  <info>OK</info>  %-16s %s', $name, $message));
            } catch (Throwable $exception) {
                $healthy = false;
                $this->line(sprintf('  <error>FAIL</error> %-16s %s', $name, $exception->getMessage()));
            }
        }

        if (! $healthy) {
            $this->error('Health check gagal. Periksa output di atas.');

            return self::FAILURE;
        }

        $this->info('Health check lulus.');

        return self::SUCCESS;
    }

    private function checkDatabase(): string
    {
        DB::connection()->getPdo();

        return 'koneksi aktif';
    }

    private function checkStorage(): string
    {
        $path = storage_path('app/private').DIRECTORY_SEPARATOR.'health-'.uniqid().'.tmp';

        File::ensureDirectoryExists(dirname($path), 0755, true);
        File::put($path, 'ok');

        try {
            if (File::get($path) !== 'ok') {
                throw new \RuntimeException('tulis/storage tidak konsisten');
            }
        } finally {
            File::delete($path);
        }

        return 'dapat ditulis';
    }

    private function checkCache(): string
    {
        $key = 'gwt:health:'.uniqid();

        Cache::put($key, 'ok', now()->addMinute());

        try {
            if (Cache::get($key) !== 'ok') {
                throw new \RuntimeException('cache tidak mengembalikan nilai');
            }
        } finally {
            Cache::forget($key);
        }

        return 'dapat ditulis';
    }

    private function checkAppKey(): string
    {
        if (blank(config('app.key'))) {
            throw new \RuntimeException('APP_KEY belum diisi');
        }

        return 'terkonfigurasi';
    }

    private function checkBackupDirectory(): string
    {
        $directory = (string) config('backup.directory');

        File::ensureDirectoryExists($directory, 0755, true);

        if (! is_writable($directory)) {
            throw new \RuntimeException('direktori backup tidak dapat ditulis');
        }

        return 'dapat ditulis';
    }
}
