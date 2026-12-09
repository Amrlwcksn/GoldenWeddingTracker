<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Throwable;

class BackupDatabase extends Command
{
    /** @var string */
    protected $signature = 'gwt:db:backup';

    /** @var string */
    protected $description = 'Membuat backup database MySQL ke storage privat dan membersihkan yang lama.';

    public function handle(): int
    {
        /** @var array<string, mixed> $database */
        $database = config('backup.database', []);

        if (($database['driver'] ?? null) !== 'mysql') {
            $this->error('Backup otomatis hanya mendukung koneksi mysql.');

            return self::FAILURE;
        }

        $directory = (string) config('backup.directory');

        try {
            File::ensureDirectoryExists($directory, 0755, true);
        } catch (Throwable $exception) {
            Log::error('backup.directory_failed', ['error' => $exception->getMessage()]);
            $this->error('Direktori backup tidak dapat dibuat: '.$exception->getMessage());

            return self::FAILURE;
        }

        $name = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $database['name']) ?: 'database';
        $filename = sprintf('gwt-%s-%s.sql', $name, now()->format('Ymd-His'));
        $path = $directory.DIRECTORY_SEPARATOR.$filename;

        $command = [
            'mysqldump',
            '--host='.(string) $database['host'],
            '--port='.(string) $database['port'],
            '--user='.(string) $database['username'],
            ($database['single_transaction'] ?? false) === true ? '--single-transaction' : '--skip-lock-tables',
            '--quick',
            '--routines',
            '--triggers',
            '--set-gtid-purged=OFF',
            '--no-tablespaces',
            (string) $database['name'],
        ];

        $result = Process::timeout(600)
            ->env(['MYSQL_PWD' => (string) $database['password']])
            ->run($command);

        if ($result->failed()) {
            Log::error('backup.dump_failed', ['error' => $result->errorOutput()]);
            $this->error('mysqldump gagal: '.trim($result->errorOutput()));

            return self::FAILURE;
        }

        $sql = $result->output();

        if (trim($sql) === '') {
            Log::error('backup.dump_empty', ['file' => $filename]);
            $this->error('Hasil backup kosong; file tidak disimpan.');

            return self::FAILURE;
        }

        File::put($path, $sql);

        $pruned = $this->pruneOldBackups($directory);

        Log::info('backup.completed', [
            'file' => $filename,
            'bytes' => strlen($sql),
            'pruned' => $pruned,
        ]);

        $this->info(sprintf(
            'Backup berhasil: %s (%s byte, %s file lama dihapus).',
            $path,
            number_format(strlen($sql), 0, ',', '.'),
            $pruned
        ));

        return self::SUCCESS;
    }

    private function pruneOldBackups(string $directory): int
    {
        $cutoff = Carbon::now()->subDays((int) config('backup.retention_days', 30));
        $deleted = 0;

        foreach (File::allFiles($directory) as $file) {
            if ($file->getExtension() !== 'sql') {
                continue;
            }

            if (Carbon::createFromTimestamp($file->getMTime())->lt($cutoff)) {
                File::delete($file->getPathname());
                $deleted++;
            }
        }

        return $deleted;
    }
}
