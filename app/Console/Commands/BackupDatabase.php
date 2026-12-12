<?php

namespace App\Console\Commands;

use App\Exceptions\BackupException;
use App\Services\BackupService;
use Illuminate\Console\Command;
use Throwable;

class BackupDatabase extends Command
{
    /** @var string */
    protected $signature = 'gwt:db:backup {--database-only : Hanya file SQL tanpa file privat}';

    /** @var string */
    protected $description = 'Membuat paket backup MySQL (+ file privat) di storage privat dan membersihkan yang lama.';

    public function __construct(private readonly BackupService $backups)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $result = $this->backups->create(databaseOnly: (bool) $this->option('database-only'));
        } catch (BackupException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (Throwable $exception) {
            $this->error('Backup gagal: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Backup berhasil: %s (%s byte, SHA-256 %s, %s file lama dihapus).',
            $result['path'],
            number_format($result['size'], 0, ',', '.'),
            substr($result['checksum'], 0, 12).'…',
            $result['pruned']
        ));

        return self::SUCCESS;
    }
}
