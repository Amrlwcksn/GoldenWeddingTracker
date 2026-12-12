<?php

namespace App\Services;

use App\Exceptions\BackupException;
use App\Exceptions\BackupRestoreCriticalException;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Throwable;
use ZipArchive;

/**
 * Membuat, memeriksa, dan memulihkan paket backup GWT.
 *
 * Format paket:
 *   gwt-backup-YYYYMMDD-HHMMSS.zip
 *   ├── manifest.json
 *   ├── database.sql
 *   └── storage/{documents,media,branding}/...
 *
 * File selalu berada di disk privat. Semua path diverifikasi agar tidak bisa
 * keluar dari direktori backup, dan isi ZIP divalidasi sebelum diekstrak.
 */
final class BackupService
{
    private const ZIP_NAME_PATTERN = '/^gwt-backup-\d{8}-\d{6}(?:-pre-restore)?(?:-\d+)?\.zip$/';

    private const SQL_NAME_PATTERN = '/^gwt-[A-Za-z0-9_.-]+-\d{8}-\d{6}(?:-pre-restore)?(?:-\d+)?\.sql$/';

    private const INCOMING_PATTERN = '/^upload-[A-Za-z0-9]{32,64}\.zip$/';

    private const FILE_GROUPS = ['documents', 'media', 'branding'];

    /**
     * Direktori utama backup (privat).
     */
    public function directory(): string
    {
        $directory = (string) config('backup.directory', storage_path('app/private/backups'));

        if ($directory === '') {
            $directory = storage_path('app/private/backups');
        }

        File::ensureDirectoryExists($directory, 0750, true);

        return $directory;
    }

    /**
     * Direktori file ZIP yang diunggah admin untuk restore.
     */
    public function incomingDirectory(): string
    {
        $directory = $this->directory().DIRECTORY_SEPARATOR.'incoming';

        File::ensureDirectoryExists($directory, 0750, true);

        return $directory;
    }

    /**
     * Akar file privat yang ikut dibackup.
     */
    public function filesRoot(): string
    {
        return (string) config('backup.files_root', storage_path('app/private'));
    }

    /**
     * Daftar backup yang tersedia di server.
     *
     * @return array<int, array{name: string, type: string, size: int, modified_at: Carbon, has_checksum: bool, is_pre_restore: bool}>
     */
    public function list(): array
    {
        $directory = $this->directory();

        if (! File::isDirectory($directory)) {
            return [];
        }

        return collect(File::files($directory))
            ->filter(fn ($file): bool => $this->isKnownBackupName($file->getFilename()))
            ->map(function ($file): array {
                $name = $file->getFilename();

                return [
                    'name' => $name,
                    'type' => strtolower($file->getExtension()),
                    'size' => (int) $file->getSize(),
                    'modified_at' => Carbon::createFromTimestamp((int) $file->getMTime()),
                    'has_checksum' => File::isFile($file->getPathname().'.sha256'),
                    'is_pre_restore' => str_contains($name, '-pre-restore'),
                ];
            })
            ->sortByDesc('modified_at')
            ->values()
            ->all();
    }

    /**
     * Membuat backup baru.
     *
     * @return array{name: string, path: string, size: int, checksum: string, pruned: int, type: string}
     */
    public function create(bool $databaseOnly = false, bool $preRestore = false): array
    {
        $this->assertMysql();

        $lock = Cache::lock('gwt:backup', 1800);

        if (! $lock->get()) {
            throw new BackupException('Proses backup lain sedang berjalan. Coba lagi setelah selesai.');
        }

        try {
            $directory = $this->directory();

            $result = $databaseOnly
                ? $this->createDatabaseDump($directory, $preRestore)
                : $this->createZipBackup($directory, $preRestore);

            $result['pruned'] = $this->prune();

            Log::info('backup.completed', [
                'file' => $result['name'],
                'bytes' => $result['size'],
                'checksum' => $result['checksum'],
                'pruned' => $result['pruned'],
                'pre_restore' => $preRestore,
            ]);

            return $result;
        } finally {
            $lock->release();
        }
    }

    /**
     * Verifikasi integritas file backup.
     *
     * @return array{name: string, path: string, type: string, size: int, sha256: string, manifest: array<string, mixed>|null, created_at: string|null, database: array<string, mixed>, tables: int, files: array<string, mixed>, sidecar: bool}
     */
    public function verify(string $path, bool $allowExternal = false): array
    {
        $path = $allowExternal
            ? $this->assertExistingFile($path)
            : $this->assertInsideAllowedRoot($path);

        if (! File::isFile($path)) {
            throw new BackupException('File backup tidak ditemukan.');
        }

        return str_ends_with(strtolower($path), '.zip')
            ? $this->verifyZip($path)
            : $this->verifySql($path);
    }

    /**
     * Menyimpan file ZIP yang diunggah admin ke folder incoming.
     *
     * @return array{token: string, name: string, size: int}
     */
    public function storeIncoming(UploadedFile $file): array
    {
        $token = Str::random(40);
        $directory = $this->incomingDirectory();
        $storedName = 'upload-'.$token.'.zip';
        $target = $directory.DIRECTORY_SEPARATOR.$storedName;
        $originalName = $file->getClientOriginalName();

        try {
            $file->move($directory, $storedName);
        } catch (Throwable $exception) {
            throw new BackupException('File upload tidak dapat disimpan di server.', 0, $exception);
        }

        if (! File::isFile($target)) {
            throw new BackupException('File upload tidak dapat disimpan di server.');
        }

        try {
            $preview = $this->verify($target);
        } catch (Throwable $exception) {
            File::delete($target);

            throw $exception instanceof BackupException
                ? $exception
                : new BackupException('File ZIP bukan backup GWT yang valid: '.$exception->getMessage(), 0, $exception);
        }

        $name = $this->sanitizeUploadedName($originalName);

        return [
            'token' => $token,
            'name' => $name !== '' ? $name : $storedName,
            'size' => (int) ($preview['size'] ?? filesize($target)),
        ];
    }

    /**
     * Menghapus file upload sementara.
     */
    public function deleteIncoming(string $token): void
    {
        $path = $this->resolveIncoming($token);

        File::delete([$path, $path.'.sha256']);
    }

    /**
     * Path file backup di daftar server dari nama file.
     */
    public function resolveBackupFile(string $name): string
    {
        $name = basename($name);

        if (! $this->isKnownBackupName($name)) {
            throw new BackupException('Nama file backup tidak valid.');
        }

        return $this->assertInsideAllowedRoot($this->directory().DIRECTORY_SEPARATOR.$name);
    }

    /**
     * Path file incoming dari token upload.
     */
    public function resolveIncoming(string $token): string
    {
        if (! preg_match('/^[A-Za-z0-9]{32,64}$/', $token)) {
            throw new BackupException('Token upload tidak valid.');
        }

        $name = 'upload-'.$token.'.zip';

        if (! preg_match(self::INCOMING_PATTERN, $name)) {
            throw new BackupException('Nama file upload tidak valid.');
        }

        return $this->assertInsideAllowedRoot($this->incomingDirectory().DIRECTORY_SEPARATOR.$name);
    }

    /**
     * Menghapus backup dari server beserta sidecar checksum.
     */
    public function delete(string $name): void
    {
        $path = $this->resolveBackupFile($name);
        $label = basename($path);

        File::delete([$path, $path.'.sha256']);

        Log::warning('backup.deleted', ['file' => $label]);
    }

    /**
     * Memulihkan database (dan file privat) dari paket backup.
     *
     * Urutan aman: verifikasi → backup pra-restore → maintenance mode →
     * import database → ekstrak file → flush cache → maintenance selesai.
     * Jika import/ekstrak gagal, backup pra-restore dipulihkan otomatis.
     *
     * @return array{file: string, pre_restore: string|null, type: string, database: string|null, health: bool, duration_seconds: int}
     */
    public function restore(string $path, ?User $actor = null, bool $allowExternal = false): array
    {
        $this->assertMysql();

        $path = $allowExternal
            ? $this->assertExistingFile($path)
            : $this->assertInsideAllowedRoot($path);
        $verified = $this->verify($path, $allowExternal);
        $startedAt = now();
        $preRestore = null;
        $maintenanceEnabled = false;

        if ((bool) config('backup.pre_restore', true)) {
            $preRestore = $this->create(preRestore: true);
        }

        try {
            Artisan::call('down');
            $maintenanceEnabled = true;
        } catch (Throwable $exception) {
            Log::error('backup.maintenance_failed', ['error' => $exception->getMessage()]);

            throw new BackupException('Restore dibatalkan: maintenance mode tidak dapat diaktifkan.', 0, $exception);
        }

        try {
            $database = $this->extractDatabase($path);
            $this->importDatabase($database['path']);
            $this->restoreFiles($path, $verified);
            Cache::flush();

            Artisan::call('up');
            $maintenanceEnabled = false;

            $health = $this->healthCheck();

            Log::warning('backup.restore_completed', [
                'file' => basename($path),
                'pre_restore' => $preRestore['name'] ?? null,
                'admin_id' => $actor?->id_user,
                'admin_email' => $actor?->email,
                'health' => $health,
            ]);

            return [
                'file' => basename($path),
                'pre_restore' => $preRestore['name'] ?? null,
                'type' => $verified['type'],
                'database' => $verified['database']['name'] ?? null,
                'health' => $health,
                'duration_seconds' => max(0, (int) $startedAt->diffInSeconds(now())),
            ];
        } catch (Throwable $failure) {
            Log::error('backup.restore_failed', [
                'file' => basename($path),
                'error' => $failure->getMessage(),
                'pre_restore' => $preRestore['name'] ?? null,
                'admin_id' => $actor?->id_user,
            ]);

            return $this->handleRestoreFailure($failure, $preRestore, $maintenanceEnabled, $path);
        } finally {
            if (isset($database['cleanup']) && is_callable($database['cleanup'])) {
                $database['cleanup']();
            }
        }
    }

    /**
     * Hapus backup lama sesuai konfigurasi retensi dan bersihkan upload basi.
     */
    public function prune(): int
    {
        $directory = $this->directory();
        $cutoff = Carbon::now()->subDays((int) config('backup.retention_days', 30));
        $deleted = 0;

        foreach (File::files($directory) as $file) {
            $name = $file->getFilename();

            if (! $this->isKnownBackupName($name)) {
                continue;
            }

            if (Carbon::createFromTimestamp((int) $file->getMTime())->lt($cutoff)) {
                File::delete([$file->getPathname(), $file->getPathname().'.sha256']);
                $deleted++;
            }
        }

        $incomingCutoff = Carbon::now()->subDay();

        foreach (File::files($this->incomingDirectory()) as $file) {
            if (Carbon::createFromTimestamp((int) $file->getMTime())->lt($incomingCutoff)) {
                File::delete($file->getPathname());
            }
        }

        return $deleted;
    }

    /**
     * @return array{name: string, path: string, size: int, checksum: string, pruned: int, type: string}
     */
    private function createZipBackup(string $directory, bool $preRestore): array
    {
        $workDirectory = $directory.DIRECTORY_SEPARATOR.'.work-'.Str::random(16);
        File::ensureDirectoryExists($workDirectory, 0700, true);

        try {
            $sqlPath = $workDirectory.DIRECTORY_SEPARATOR.'database.sql';
            $manifestPath = $workDirectory.DIRECTORY_SEPARATOR.'manifest.json';

            $this->dumpDatabase($sqlPath);

            $manifest = $this->buildManifest($sqlPath);
            File::put($manifestPath, json_encode(
                $manifest,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            ));

            $filename = $this->makeFilename($directory, $preRestore);
            $temporaryZip = $directory.DIRECTORY_SEPARATOR.'.'.$filename.'.tmp';
            $finalZip = $directory.DIRECTORY_SEPARATOR.$filename;

            try {
                $this->writeZip($temporaryZip, $sqlPath, $manifestPath);
                File::move($temporaryZip, $finalZip);
            } catch (Throwable $exception) {
                File::delete($temporaryZip);

                throw $exception;
            }

            $checksum = hash_file('sha256', $finalZip);

            $this->writeAtomic($finalZip.'.sha256', $checksum.'  '.$filename.PHP_EOL);

            return [
                'name' => $filename,
                'path' => $finalZip,
                'size' => (int) File::size($finalZip),
                'checksum' => $checksum,
                'pruned' => 0,
                'type' => 'zip',
            ];
        } finally {
            File::deleteDirectory($workDirectory);
        }
    }

    /**
     * @return array{name: string, path: string, size: int, checksum: string, pruned: int, type: string}
     */
    private function createDatabaseDump(string $directory, bool $preRestore): array
    {
        $name = preg_replace('/[^A-Za-z0-9_.-]/', '_', (string) config('backup.database.name')) ?: 'database';
        $base = 'gwt-'.$name.'-'.now()->format('Ymd-His').($preRestore ? '-pre-restore' : '');
        $filename = $this->uniqueName($directory, $base, 'sql');
        $temporary = $directory.DIRECTORY_SEPARATOR.'.'.$filename.'.tmp';
        $final = $directory.DIRECTORY_SEPARATOR.$filename;

        $this->dumpDatabase($temporary);
        File::move($temporary, $final);

        $checksum = hash_file('sha256', $final);
        $this->writeAtomic($final.'.sha256', $checksum.'  '.$filename.PHP_EOL);

        return [
            'name' => $filename,
            'path' => $final,
            'size' => (int) File::size($final),
            'checksum' => $checksum,
            'pruned' => 0,
            'type' => 'sql',
        ];
    }

    private function dumpDatabase(string $path): void
    {
        $database = config('backup.database', []);

        $command = array_merge(
            [
                'mysqldump',
                '--host='.(string) $database['host'],
                '--port='.(string) $database['port'],
                '--user='.(string) $database['username'],
            ],
            $this->dumpOptions(),
            [
                '--result-file='.$path,
                (string) $database['name'],
            ]
        );

        $result = Process::timeout(600)
            ->env(['MYSQL_PWD' => (string) $database['password']])
            ->run($command);

        if ($result->failed()) {
            throw new BackupException('mysqldump gagal: '.trim($result->errorOutput()));
        }

        /*
         * Pada environment nyata mysqldump menulis langsung ke --result-file.
         * Fallback output dipakai agar pemanggilan tetap kompatibel dengan
         * driver proses/tes yang mengembalikan isi lewat stdout.
         */
        if (! File::isFile($path) || File::size($path) === 0) {
            $output = $result->output();

            if (trim($output) === '') {
                throw new BackupException('Hasil dump database kosong; backup dibatalkan.');
            }

            File::put($path, $output);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildManifest(string $sqlPath): array
    {
        $database = config('backup.database', []);

        return [
            'version' => 1,
            'created_at' => now()->toIso8601String(),
            'app' => [
                'name' => (string) config('gwt.brand.name', 'Golden Wedding Tracker'),
                'laravel' => app()->version(),
                'php' => PHP_VERSION,
            ],
            'database' => [
                'name' => (string) $database['name'],
                'driver' => (string) $database['driver'],
                'server_version' => $this->serverVersion(),
            ],
            'dump' => [
                'options' => $this->dumpOptions(),
            ],
            'files' => $this->fileSummary(),
            'tables' => $this->tableSummary(),
            'checksums' => [
                'database.sql' => 'sha256:'.hash_file('sha256', $sqlPath),
            ],
        ];
    }

    private function writeZip(string $path, string $sqlPath, string $manifestPath): void
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new BackupException('File ZIP backup tidak dapat dibuat.');
        }

        try {
            if (! $zip->addFile($sqlPath, 'database.sql')) {
                throw new BackupException('Gagal menambahkan database.sql ke ZIP backup.');
            }

            if (! $zip->addFile($manifestPath, 'manifest.json')) {
                throw new BackupException('Gagal menambahkan manifest.json ke ZIP backup.');
            }

            $zip->addEmptyDir('storage');

            if ((bool) config('backup.include_files', true)) {
                foreach (self::FILE_GROUPS as $group) {
                    $zip->addEmptyDir('storage/'.$group);
                    $root = $this->filesRoot().DIRECTORY_SEPARATOR.$group;

                    if (! File::isDirectory($root)) {
                        continue;
                    }

                    foreach (File::allFiles($root) as $file) {
                        $relative = str_replace('\\', '/', $file->getRelativePathname());
                        $entry = 'storage/'.$group.'/'.$relative;

                        if (! $zip->addFile($file->getPathname(), $entry)) {
                            throw new BackupException('Gagal menambahkan file '.$entry.' ke ZIP backup.');
                        }
                    }
                }
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function verifyZip(string $path): array
    {
        $sidecar = File::isFile($path.'.sha256');

        if ($sidecar) {
            $recorded = $this->readSidecar($path.'.sha256');

            if ($recorded !== null && ! hash_equals($recorded, hash_file('sha256', $path))) {
                throw new BackupException('Checksum file ZIP tidak cocok. File backup mungkin rusak atau berubah.');
            }
        }

        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new BackupException('File ZIP tidak dapat dibuka.');
        }

        try {
            $entries = [];
            $hasManifest = false;
            $hasDatabase = false;

            for ($index = 0; $index < $zip->numFiles; $index++) {
                $name = (string) $zip->getNameIndex($index);
                $this->assertSafeZipEntry($name, $zip, $index);
                $entries[] = $name;

                if ($name === 'manifest.json') {
                    $hasManifest = true;
                }

                if ($name === 'database.sql') {
                    $hasDatabase = true;
                }
            }

            if (! $hasManifest || ! $hasDatabase) {
                throw new BackupException('ZIP backup tidak lengkap: wajib ada manifest.json dan database.sql.');
            }

            $manifestJson = $zip->getFromName('manifest.json');

            if ($manifestJson === false) {
                throw new BackupException('Manifest backup tidak dapat dibaca.');
            }

            $manifest = json_decode($manifestJson, true);

            if (! is_array($manifest) || ($manifest['version'] ?? null) !== 1) {
                throw new BackupException('Manifest backup tidak valid.');
            }

            $expected = $manifest['checksums']['database.sql'] ?? null;

            if (! is_string($expected) || $expected === '') {
                throw new BackupException('Manifest tidak memuat checksum database.sql.');
            }

            $actual = $this->zipEntrySha256($zip, 'database.sql');

            if (! hash_equals($this->normalizeChecksum($expected), $actual)) {
                throw new BackupException('Checksum database.sql di dalam ZIP tidak cocok dengan manifest.');
            }

            return [
                'name' => basename($path),
                'path' => $path,
                'type' => 'zip',
                'size' => (int) File::size($path),
                'sha256' => $actual,
                'manifest' => $manifest,
                'created_at' => is_string($manifest['created_at'] ?? null) ? $manifest['created_at'] : null,
                'database' => is_array($manifest['database'] ?? null) ? $manifest['database'] : [],
                'tables' => is_array($manifest['tables'] ?? null) ? count($manifest['tables']) : 0,
                'files' => is_array($manifest['files'] ?? null) ? $manifest['files'] : [],
                'sidecar' => $sidecar,
                'entries' => $entries,
            ];
        } finally {
            $zip->close();
        }
    }

    /**
     * @return array{name: string, path: string, type: string, size: int, sha256: string, manifest: null, created_at: null, database: array<string, mixed>, tables: int, files: array<string, mixed>, sidecar: bool}
     */
    private function verifySql(string $path): array
    {
        $size = (int) File::size($path);

        if ($size === 0) {
            throw new BackupException('File SQL backup kosong.');
        }

        $handle = fopen($path, 'rb');
        $head = $handle !== false ? (string) fread($handle, 8192) : '';

        if ($handle !== false) {
            fclose($handle);
        }

        if (! preg_match('/CREATE TABLE|INSERT INTO|-- (MySQL|MariaDB) dump/i', $head)) {
            throw new BackupException('File SQL tidak terlihat seperti dump database yang valid.');
        }

        $checksum = hash_file('sha256', $path);
        $sidecar = File::isFile($path.'.sha256');

        if ($sidecar) {
            $recorded = $this->readSidecar($path.'.sha256');

            if ($recorded !== null && ! hash_equals($recorded, $checksum)) {
                throw new BackupException('Checksum file SQL tidak cocok. File backup mungkin rusak atau berubah.');
            }
        }

        return [
            'name' => basename($path),
            'path' => $path,
            'type' => 'sql',
            'size' => $size,
            'sha256' => $checksum,
            'manifest' => null,
            'created_at' => null,
            'database' => [],
            'tables' => 0,
            'files' => [],
            'sidecar' => $sidecar,
        ];
    }

    /**
     * @return array{path: string, cleanup: callable|null}
     */
    private function extractDatabase(string $path): array
    {
        if (! str_ends_with(strtolower($path), '.zip')) {
            return ['path' => $path, 'cleanup' => null];
        }

        $temporary = $this->directory().DIRECTORY_SEPARATOR.'.restore-'.Str::random(16);
        File::ensureDirectoryExists($temporary, 0700, true);

        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            File::deleteDirectory($temporary);

            throw new BackupException('File ZIP tidak dapat dibuka untuk restore.');
        }

        try {
            if (! $zip->extractTo($temporary, 'database.sql')) {
                throw new BackupException('database.sql tidak dapat diekstrak dari ZIP.');
            }
        } finally {
            $zip->close();
        }

        $sqlPath = $temporary.DIRECTORY_SEPARATOR.'database.sql';

        if (! File::isFile($sqlPath) || File::size($sqlPath) === 0) {
            File::deleteDirectory($temporary);

            throw new BackupException('database.sql hasil ekstrak kosong atau tidak ditemukan.');
        }

        return [
            'path' => $sqlPath,
            'cleanup' => function () use ($temporary): void {
                File::deleteDirectory($temporary);
            },
        ];
    }

    private function importDatabase(string $path): void
    {
        $database = config('backup.database', []);
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new BackupException('File SQL restore tidak dapat dibaca.');
        }

        $command = [
            'mysql',
            '--host='.(string) $database['host'],
            '--port='.(string) $database['port'],
            '--user='.(string) $database['username'],
            '--binary-mode',
            '--default-character-set=utf8mb4',
            (string) $database['name'],
        ];

        try {
            $result = Process::timeout((int) config('backup.restore_timeout_seconds', 600))
                ->env(['MYSQL_PWD' => (string) $database['password']])
                ->input($handle)
                ->run($command);
        } finally {
            fclose($handle);
        }

        if ($result->failed()) {
            throw new BackupException('Import database gagal: '.trim($result->errorOutput()));
        }
    }

    /**
     * Ganti folder file privat dengan isi `storage/` dari ZIP backup.
     *
     * @param  array<string, mixed>  $verified
     */
    private function restoreFiles(string $path, array $verified): void
    {
        if (($verified['type'] ?? null) !== 'zip') {
            return;
        }

        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new BackupException('File ZIP tidak dapat dibuka untuk memulihkan file.');
        }

        $staging = $this->directory().DIRECTORY_SEPARATOR.'.files-'.Str::random(16);

        try {
            $entries = [];

            for ($index = 0; $index < $zip->numFiles; $index++) {
                $name = (string) $zip->getNameIndex($index);

                if ($name === 'storage' || str_starts_with($name, 'storage/')) {
                    $entries[] = $name;
                }
            }

            if ($entries === []) {
                return;
            }

            File::ensureDirectoryExists($staging, 0700, true);

            if (! $zip->extractTo($staging, $entries)) {
                throw new BackupException('File privat dari ZIP tidak dapat diekstrak.');
            }
        } catch (Throwable $exception) {
            File::deleteDirectory($staging);

            throw $exception;
        } finally {
            $zip->close();
        }

        try {
            foreach (self::FILE_GROUPS as $group) {
                $source = $staging.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.$group;

                if (! File::isDirectory($source)) {
                    continue;
                }

                $this->replaceDirectory($source, $this->filesRoot().DIRECTORY_SEPARATOR.$group);
            }
        } finally {
            File::deleteDirectory($staging);
        }
    }

    /**
     * @param  array{name: string, path: string, size: int, checksum: string, pruned: int, type: string}|null  $preRestore
     */
    private function handleRestoreFailure(
        Throwable $failure,
        ?array $preRestore,
        bool $maintenanceEnabled,
        string $path
    ): never {
        $rollbackSucceeded = false;
        $rollbackFailure = null;

        if ($preRestore !== null && (bool) config('backup.rollback_on_failure', true)) {
            try {
                $this->performRollback($preRestore['path']);
                $rollbackSucceeded = true;
            } catch (Throwable $exception) {
                $rollbackFailure = $exception;
            }
        }

        if ($rollbackSucceeded) {
            try {
                Artisan::call('up');
            } catch (Throwable $exception) {
                Log::critical('backup.maintenance_release_failed', ['error' => $exception->getMessage()]);

                throw new BackupRestoreCriticalException(
                    'Data sudah dipulihkan dari backup pra-restore, tetapi maintenance mode gagal dimatikan. '.
                    'Jalankan `php artisan up` secara manual setelah memastikan aplikasi sehat.',
                    0,
                    $exception
                );
            }

            Log::warning('backup.restore_rolled_back', [
                'file' => basename($path),
                'error' => $failure->getMessage(),
                'pre_restore' => $preRestore['name'] ?? null,
            ]);

            throw new BackupException(
                'Restore gagal, tetapi data sudah dikembalikan ke kondisi sebelum restore. '.
                'Periksa log aplikasi untuk detail kegagalan.',
                0,
                $failure
            );
        }

        if ($rollbackFailure !== null) {
            Log::critical('backup.rollback_failed', [
                'file' => basename($path),
                'error' => $failure->getMessage(),
                'rollback_error' => $rollbackFailure->getMessage(),
                'pre_restore' => $preRestore['name'] ?? null,
            ]);

            throw new BackupRestoreCriticalException(
                'Restore gagal dan rollback otomatis juga gagal. Aplikasi tetap dalam maintenance mode '.
                'agar tidak menyajikan data setengah pulih. Pulihkan manual dengan '.
                '`php artisan gwt:db:restore '.($preRestore['name'] ?? 'FILE_BACKUP').' --force`, '.
                'lalu jalankan `php artisan up`.',
                0,
                $rollbackFailure
            );
        }

        if ($maintenanceEnabled) {
            try {
                Artisan::call('up');
            } catch (Throwable $exception) {
                Log::critical('backup.maintenance_release_failed', ['error' => $exception->getMessage()]);

                throw new BackupRestoreCriticalException(
                    'Restore gagal dan maintenance mode gagal dimatikan. '.
                    'Jalankan `php artisan up` secara manual setelah memeriksa kondisi aplikasi.',
                    0,
                    $exception
                );
            }
        }

        throw new BackupException('Restore gagal: '.$failure->getMessage(), 0, $failure);
    }

    private function performRollback(string $path): void
    {
        $verified = $this->verify($path);
        $database = $this->extractDatabase($path);

        try {
            $this->importDatabase($database['path']);
            $this->restoreFiles($path, $verified);
        } finally {
            if (is_callable($database['cleanup'] ?? null)) {
                $database['cleanup']();
            }
        }
    }

    /**
     * @return array<string, int>
     */
    private function fileSummary(): array
    {
        $summary = [];

        foreach (self::FILE_GROUPS as $group) {
            $summary[$group] = 0;

            if (! (bool) config('backup.include_files', true)) {
                continue;
            }

            $root = $this->filesRoot().DIRECTORY_SEPARATOR.$group;

            if (File::isDirectory($root)) {
                $summary[$group] = count(File::allFiles($root));
            }
        }

        return $summary;
    }

    /**
     * @return array<int, array{name: string, rows: int, size_bytes: int}>
     */
    private function tableSummary(): array
    {
        try {
            $rows = DB::select(
                'SELECT TABLE_NAME AS name, TABLE_ROWS AS row_count, (DATA_LENGTH + INDEX_LENGTH) AS size_bytes
                 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = ?
                 ORDER BY TABLE_NAME',
                [(string) config('backup.database.name')]
            );
        } catch (Throwable $exception) {
            Log::warning('backup.table_summary_failed', ['error' => $exception->getMessage()]);

            return [];
        }

        return array_map(fn ($row): array => [
            'name' => (string) $row->name,
            'rows' => (int) ($row->row_count ?? 0),
            'size_bytes' => (int) ($row->size_bytes ?? 0),
        ], $rows);
    }

    private function serverVersion(): ?string
    {
        try {
            $row = DB::selectOne('SELECT VERSION() AS version');

            return $row?->version !== null ? (string) $row->version : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<int, string>
     */
    private function dumpOptions(): array
    {
        $database = config('backup.database', []);

        return [
            ($database['single_transaction'] ?? false) === true ? '--single-transaction' : '--skip-lock-tables',
            '--quick',
            '--routines',
            '--triggers',
            '--set-gtid-purged=OFF',
            '--no-tablespaces',
            '--default-character-set=utf8mb4',
        ];
    }

    private function makeFilename(string $directory, bool $preRestore): string
    {
        $base = 'gwt-backup-'.now()->format('Ymd-His').($preRestore ? '-pre-restore' : '');

        return $this->uniqueName($directory, $base, 'zip');
    }

    private function uniqueName(string $directory, string $base, string $extension): string
    {
        $name = $base.'.'.$extension;
        $counter = 2;

        while (File::exists($directory.DIRECTORY_SEPARATOR.$name)) {
            $name = $base.'-'.$counter.'.'.$extension;
            $counter++;
        }

        return $name;
    }

    private function writeAtomic(string $path, string $contents): void
    {
        $temporary = $path.'.tmp';
        File::put($temporary, $contents);
        File::move($temporary, $path);
    }

    private function readSidecar(string $path): ?string
    {
        $contents = trim((string) File::get($path));
        $first = preg_split('/\s+/', $contents)[0] ?? '';
        $checksum = $this->normalizeChecksum($first);

        return preg_match('/^[a-f0-9]{64}$/i', $checksum) ? strtolower($checksum) : null;
    }

    private function normalizeChecksum(string $checksum): string
    {
        return strtolower(preg_replace('/^sha256:/i', '', trim($checksum)) ?? '');
    }

    private function zipEntrySha256(ZipArchive $zip, string $entry): string
    {
        $stream = $zip->getStream($entry);

        if ($stream === false) {
            throw new BackupException('Isi '.$entry.' tidak dapat dibaca dari ZIP.');
        }

        $context = hash_init('sha256');
        hash_update_stream($context, $stream);
        fclose($stream);

        return hash_final($context);
    }

    private function assertSafeZipEntry(string $name, ZipArchive $zip, int $index): void
    {
        $normalized = str_replace('\\', '/', $name);

        if ($normalized === '' || str_contains($normalized, "\0")) {
            throw new BackupException('ZIP berisi entri dengan nama tidak valid.');
        }

        if (str_starts_with($normalized, '/') || preg_match('/^[A-Za-z]:/', $normalized)) {
            throw new BackupException('ZIP berisi path absolut yang tidak diizinkan: '.$normalized);
        }

        foreach (explode('/', $normalized) as $part) {
            if ($part === '..') {
                throw new BackupException('ZIP berisi path traversal (..) yang tidak diizinkan: '.$normalized);
            }
        }

        if (defined(ZipArchive::class.'::OPSYS_UNIX')) {
            $operations = 0;
            $attributes = 0;

            if ($zip->getExternalAttributesIndex($index, $operations, $attributes)
                && $operations === ZipArchive::OPSYS_UNIX
                && ((($attributes >> 16) & 0170000) === 0120000)) {
                throw new BackupException('ZIP berisi symlink yang tidak diizinkan: '.$normalized);
            }
        }
    }

    private function replaceDirectory(string $source, string $target): void
    {
        $trash = $target.'.replaced-'.Str::random(8);
        $hadOld = File::isDirectory($target);

        if ($hadOld && ! @rename($target, $trash)) {
            File::copyDirectory($target, $trash);
            File::deleteDirectory($target);
        }

        try {
            File::ensureDirectoryExists(dirname($target), 0750, true);

            if (! @rename($source, $target)) {
                File::copyDirectory($source, $target);
                File::deleteDirectory($source);
            }
        } catch (Throwable $exception) {
            if ($hadOld && File::isDirectory($trash) && ! File::isDirectory($target)) {
                @rename($trash, $target);
            }

            throw $exception;
        }

        if ($hadOld) {
            File::deleteDirectory($trash);
        }
    }

    private function healthCheck(): bool
    {
        try {
            DB::connection()->getPdo();
            DB::select('SELECT 1');

            return true;
        } catch (Throwable $exception) {
            Log::error('backup.health_check_failed', ['error' => $exception->getMessage()]);

            return false;
        }
    }

    private function assertInsideAllowedRoot(string $path): string
    {
        $real = realpath($path);

        if ($real === false || ! is_file($real)) {
            throw new BackupException('File backup tidak ditemukan.');
        }

        foreach ([$this->directory(), $this->incomingDirectory()] as $root) {
            $realRoot = realpath($root);

            if ($realRoot !== false && str_starts_with($real, $realRoot.DIRECTORY_SEPARATOR)) {
                return $real;
            }
        }

        throw new BackupException('Akses file backup di luar direktori backup ditolak.');
    }

    /**
     * Path file yang dipilih operator lewat CLI (boleh di luar direktori backup).
     */
    private function assertExistingFile(string $path): string
    {
        $real = realpath($path);

        if ($real === false || ! is_file($real)) {
            throw new BackupException('File backup tidak ditemukan.');
        }

        return $real;
    }

    private function isKnownBackupName(string $name): bool
    {
        return (bool) preg_match(self::ZIP_NAME_PATTERN, $name)
            || (bool) preg_match(self::SQL_NAME_PATTERN, $name);
    }

    private function assertMysql(): void
    {
        if ((string) config('backup.database.driver') !== 'mysql') {
            throw new BackupException('Backup/restore hanya mendukung koneksi database MySQL.');
        }
    }

    private function sanitizeUploadedName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F]/', '', $name) ?? '';

        return trim($name);
    }
}
