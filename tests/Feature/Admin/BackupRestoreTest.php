<?php

namespace Tests\Feature\Admin;

use App\Exceptions\BackupException;
use App\Models\Client;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class BackupRestoreTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        Config::set('backup.directory', Storage::disk('local')->path('backups'));
        Config::set('backup.files_root', Storage::disk('local')->path(''));
        Config::set('backup.include_files', true);
        Config::set('backup.pre_restore', true);
        Config::set('backup.rollback_on_failure', true);
        Config::set('backup.database.driver', 'mysql');
        Config::set('backup.retention_days', 30);
        Config::set('backup.max_upload_mb', 200);
    }

    protected function tearDown(): void
    {
        if (app()->isDownForMaintenance()) {
            Artisan::call('up');
        }

        parent::tearDown();
    }

    private function admin(): User
    {
        return User::where('email', config('gwt.admin.email'))->firstOrFail();
    }

    private function backupDirectory(): string
    {
        $directory = (string) config('backup.directory');
        File::ensureDirectoryExists($directory);

        return $directory;
    }

    /**
     * @param  array<string, string>|null  $entries
     */
    private function makeBackupZip(
        string $name = 'gwt-backup-20261212-120000.zip',
        ?array $entries = null,
        ?string $databaseSql = null,
        bool $writeSidecar = true
    ): string {
        $sql = $databaseSql ?? "-- MySQL dump\nCREATE TABLE sample (id int);\n";
        $manifest = [
            'version' => 1,
            'created_at' => now()->toIso8601String(),
            'app' => ['name' => 'Golden Wedding Tracker', 'laravel' => app()->version(), 'php' => PHP_VERSION],
            'database' => ['name' => 'golden_wedding_test', 'driver' => 'mysql', 'server_version' => '8.0'],
            'dump' => ['options' => ['--skip-lock-tables', '--quick']],
            'files' => ['documents' => 1, 'media' => 1, 'branding' => 1],
            'tables' => [['name' => 'sample', 'rows' => 0, 'size_bytes' => 0]],
            'checksums' => ['database.sql' => 'sha256:'.hash('sha256', $sql)],
        ];

        $entries ??= [
            'database.sql' => $sql,
            'manifest.json' => json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'storage/documents/baru.txt' => 'dokumen baru',
            'storage/media/baru.jpg' => 'media baru',
            'storage/branding/logo.txt' => 'branding baru',
        ];

        $path = $this->backupDirectory().DIRECTORY_SEPARATOR.$name;
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);

        foreach ($entries as $entry => $content) {
            $this->assertTrue($zip->addFromString($entry, $content));
        }

        $this->assertTrue($zip->close());

        if ($writeSidecar) {
            File::put($path.'.sha256', hash_file('sha256', $path).'  '.$name.PHP_EOL);
        }

        return $path;
    }

    /**
     * @return object{imports: int}
     */
    private function fakeRuntimeProcesses(bool $firstImportFails = false, bool $secondImportFails = false): object
    {
        $state = (object) ['imports' => 0];

        Process::fake(function ($process) use ($state, $firstImportFails, $secondImportFails) {
            $command = is_array($process->command)
                ? implode(' ', $process->command)
                : (string) $process->command;

            if (str_contains($command, 'mysqldump')) {
                return Process::result(output: "-- MySQL dump\nCREATE TABLE sample (id int);\n");
            }

            $state->imports++;

            if ($state->imports === 1 && $firstImportFails) {
                return Process::result('', 'import gagal', 1);
            }

            if ($state->imports === 2 && $secondImportFails) {
                return Process::result('', 'rollback gagal', 1);
            }

            return Process::result();
        });

        return $state;
    }

    private function restorePayload(string $source, string $reference): array
    {
        return [
            'source' => $source,
            $source === 'upload' ? 'token' : 'file' => $reference,
            'confirmation' => 'RESTORE',
            'current_password' => 'password',
        ];
    }

    public function test_admin_can_open_backup_page_and_other_roles_are_forbidden(): void
    {
        $this->get(route('admin.backups.index'))->assertRedirect(route('login'));

        $client = Client::factory()->create();

        $this->actingAs($client->user)
            ->get(route('admin.backups.index'))
            ->assertForbidden();

        $this->actingAs($this->admin())
            ->get(route('admin.backups.index'))
            ->assertOk()
            ->assertSee('Backup &amp; Restore', false)
            ->assertSee('Buat Backup Sekarang')
            ->assertSee('Restore dari File Komputer');
    }

    public function test_admin_can_create_zip_backup_with_database_manifest_and_private_files(): void
    {
        Storage::disk('local')->put('documents/kontrak.txt', 'kontrak');
        Storage::disk('local')->put('media/foto.jpg', 'foto');
        Storage::disk('local')->put('branding/logo.png', 'logo');

        Process::fake(function ($process) {
            $command = is_array($process->command)
                ? implode(' ', $process->command)
                : (string) $process->command;

            if (str_contains($command, 'mysqldump')) {
                return Process::result(output: "-- MySQL dump\nCREATE TABLE projects (id int);\n");
            }

            return Process::result();
        });

        $this->actingAs($this->admin())
            ->post(route('admin.backups.store'))
            ->assertRedirect(route('admin.backups.index'))
            ->assertSessionHas('success');

        $files = collect(File::files($this->backupDirectory()))
            ->filter(fn ($file) => str_ends_with($file->getFilename(), '.zip'));

        $this->assertCount(1, $files);
        $path = $files->first()->getPathname();

        $this->assertFileExists($path.'.sha256');
        $this->assertSame(
            hash_file('sha256', $path),
            trim(explode('  ', (string) File::get($path.'.sha256'))[0])
        );

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $this->assertNotFalse($zip->getFromName('database.sql'));
        $this->assertNotFalse($zip->getFromName('manifest.json'));
        $this->assertSame('kontrak', $zip->getFromName('storage/documents/kontrak.txt'));
        $this->assertSame('foto', $zip->getFromName('storage/media/foto.jpg'));
        $this->assertSame('logo', $zip->getFromName('storage/branding/logo.png'));

        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
        $zip->close();

        $this->assertSame(1, $manifest['version']);
        $this->assertSame(
            'sha256:'.hash('sha256', "-- MySQL dump\nCREATE TABLE projects (id int);\n"),
            $manifest['checksums']['database.sql']
        );
        $this->assertSame(1, $manifest['files']['documents']);
        $this->assertGreaterThan(0, count($manifest['tables']));

        $this->artisan('gwt:db:verify', ['file' => basename($path)])->assertSuccessful();
    }

    public function test_restore_requires_exact_phrase_and_valid_admin_password(): void
    {
        $path = $this->makeBackupZip();

        $this->actingAs($this->admin())
            ->from(route('admin.backups.restore.preview', ['file' => basename($path)]))
            ->post(route('admin.backups.restore'), [
                'source' => 'server',
                'file' => basename($path),
                'confirmation' => 'HAPUS',
                'current_password' => 'password-salah',
            ])
            ->assertRedirect(route('admin.backups.restore.preview', ['file' => basename($path)]))
            ->assertSessionHasErrors(['confirmation', 'current_password']);
    }

    public function test_restore_from_server_creates_pre_restore_backup_and_replaces_private_files(): void
    {
        Storage::disk('local')->put('documents/lama.txt', 'lama');
        Storage::disk('local')->put('media/foto-lama.jpg', 'lama');
        $path = $this->makeBackupZip();

        $state = $this->fakeRuntimeProcesses();

        $this->actingAs($this->admin())
            ->post(route('admin.backups.restore'), $this->restorePayload('server', basename($path)))
            ->assertRedirect(route('admin.backups.index'))
            ->assertSessionHas('success');

        $this->assertSame(1, $state->imports);
        $this->assertFalse(app()->isDownForMaintenance());

        $preRestore = collect(File::files($this->backupDirectory()))
            ->first(fn ($file) => str_contains($file->getFilename(), '-pre-restore.zip'));

        $this->assertNotNull($preRestore);
        $this->assertFileExists($preRestore->getPathname());

        $this->assertSame('dokumen baru', Storage::disk('local')->get('documents/baru.txt'));
        $this->assertSame('media baru', Storage::disk('local')->get('media/baru.jpg'));
        $this->assertSame('branding baru', Storage::disk('local')->get('branding/logo.txt'));
        $this->assertFalse(Storage::disk('local')->exists('documents/lama.txt'));
        $this->assertFalse(Storage::disk('local')->exists('media/foto-lama.jpg'));
    }

    public function test_restore_from_upload_validates_preview_and_cleans_incoming_file(): void
    {
        $path = $this->makeBackupZip(name: 'gwt-backup-20261212-130000.zip');
        $this->fakeRuntimeProcesses();

        $upload = new UploadedFile($path, basename($path), 'application/zip', null, true);

        $response = $this->actingAs($this->admin())
            ->post(route('admin.backups.upload'), ['backup' => $upload])
            ->assertRedirect()
            ->assertSessionHas('success');

        $incoming = File::files($this->backupDirectory().DIRECTORY_SEPARATOR.'incoming');
        $this->assertCount(1, $incoming);

        $token = preg_replace('/^upload-|\.zip$/', '', $incoming[0]->getFilename());

        $this->actingAs($this->admin())
            ->get(route('admin.backups.upload.preview', ['token' => $token]))
            ->assertOk()
            ->assertSee('Pratinjau Restore')
            ->assertSee('Checksum valid')
            ->assertSee('Mulai Restore');

        $this->actingAs($this->admin())
            ->post(route('admin.backups.restore'), $this->restorePayload('upload', $token))
            ->assertRedirect(route('admin.backups.index'))
            ->assertSessionHas('success');

        $this->assertSame([], File::files($this->backupDirectory().DIRECTORY_SEPARATOR.'incoming'));
        $this->assertSame('dokumen baru', Storage::disk('local')->get('documents/baru.txt'));
    }

    public function test_upload_rejects_zip_without_manifest_or_database(): void
    {
        $path = $this->backupDirectory().DIRECTORY_SEPARATOR.'gwt-backup-20261212-140000.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('readme.txt', 'bukan backup');
        $zip->close();

        $upload = new UploadedFile($path, 'gwt-backup-20261212-140000.zip', 'application/zip', null, true);

        $this->actingAs($this->admin())
            ->post(route('admin.backups.upload'), ['backup' => $upload])
            ->assertRedirect(route('admin.backups.index'))
            ->assertSessionHas('error');

        $this->assertSame([], File::files($this->backupDirectory().DIRECTORY_SEPARATOR.'incoming'));
    }

    public function test_zip_slip_entries_are_rejected(): void
    {
        $path = $this->backupDirectory().DIRECTORY_SEPARATOR.'gwt-backup-20261212-150000.zip';
        $sql = "-- MySQL dump\nCREATE TABLE sample (id int);\n";
        $manifest = [
            'version' => 1,
            'checksums' => ['database.sql' => 'sha256:'.hash('sha256', $sql)],
        ];

        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('../evil.txt', 'evil');
        $zip->addFromString('database.sql', $sql);
        $zip->addFromString('manifest.json', json_encode($manifest));
        $zip->close();

        $upload = new UploadedFile($path, 'gwt-backup-20261212-150000.zip', 'application/zip', null, true);

        $this->actingAs($this->admin())
            ->post(route('admin.backups.upload'), ['backup' => $upload])
            ->assertRedirect(route('admin.backups.index'))
            ->assertSessionHas('error');

        $this->assertFalse(File::exists(base_path('evil.txt')));
    }

    public function test_tampered_database_entry_is_rejected_by_manifest_checksum(): void
    {
        $path = $this->makeBackupZip(
            name: 'gwt-backup-20261212-160000.zip',
            databaseSql: "-- MySQL dump\nCREATE TABLE asli (id int);\n"
        );

        // Ganti isi database.sql tanpa memperbarui checksum manifest.
        $zip = new ZipArchive;
        $zip->open($path);
        $zip->deleteName('database.sql');
        $zip->addFromString('database.sql', "-- MySQL dump\nCREATE TABLE palsu (id int);\n");
        $zip->close();

        File::put($path.'.sha256', hash_file('sha256', $path).'  '.basename($path).PHP_EOL);

        $upload = new UploadedFile($path, basename($path), 'application/zip', null, true);

        $this->actingAs($this->admin())
            ->post(route('admin.backups.upload'), ['backup' => $upload])
            ->assertRedirect(route('admin.backups.index'))
            ->assertSessionHas('error');
    }

    public function test_restore_failure_rolls_back_to_pre_restore_backup_and_releases_maintenance_mode(): void
    {
        Storage::disk('local')->put('documents/lama.txt', 'lama');
        $path = $this->makeBackupZip();

        $state = $this->fakeRuntimeProcesses(firstImportFails: true);

        $this->actingAs($this->admin())
            ->post(route('admin.backups.restore'), $this->restorePayload('server', basename($path)))
            ->assertRedirect(route('admin.backups.index'))
            ->assertSessionHas('error');

        $this->assertSame(2, $state->imports);
        $this->assertFalse(app()->isDownForMaintenance());
        $this->assertSame('lama', Storage::disk('local')->get('documents/lama.txt'));
    }

    public function test_restore_and_rollback_failure_keeps_maintenance_mode(): void
    {
        $path = $this->makeBackupZip();

        $this->fakeRuntimeProcesses(firstImportFails: true, secondImportFails: true);

        $this->actingAs($this->admin())
            ->post(route('admin.backups.restore'), $this->restorePayload('server', basename($path)))
            ->assertStatus(500)
            ->assertSee('Aplikasi tetap dalam maintenance mode')
            ->assertSee('gwt:db:restore');

        $this->assertTrue(app()->isDownForMaintenance());
    }

    public function test_backup_names_and_paths_cannot_escape_backup_directory(): void
    {
        $service = app(BackupService::class);

        $this->expectException(BackupException::class);
        $service->resolveBackupFile('../.env');
    }

    public function test_cli_verify_and_restore_accept_paths_outside_backup_directory(): void
    {
        $path = $this->makeBackupZip(name: 'gwt-backup-20261212-170000.zip');
        $externalDirectory = Storage::disk('local')->path('external');
        File::ensureDirectoryExists($externalDirectory);

        $external = $externalDirectory.DIRECTORY_SEPARATOR.basename($path);
        File::move($path, $external);
        File::move($path.'.sha256', $external.'.sha256');

        $this->artisan('gwt:db:verify', ['file' => $external])->assertSuccessful();

        $state = $this->fakeRuntimeProcesses();

        $this->artisan('gwt:db:restore', ['file' => $external, '--force' => true])
            ->assertSuccessful();

        $this->assertSame(1, $state->imports);
        $this->assertFalse(app()->isDownForMaintenance());
    }

    public function test_prune_removes_backups_older_than_retention(): void
    {
        Config::set('backup.retention_days', 1);

        $path = $this->makeBackupZip(name: 'gwt-backup-20200101-120000.zip');
        touch($path, now()->subDays(2)->getTimestamp());

        $this->assertFileExists($path);
        $this->assertSame(1, app(BackupService::class)->prune());
        $this->assertFileDoesNotExist($path);
        $this->assertFileDoesNotExist($path.'.sha256');
    }

    public function test_upload_over_size_limit_is_rejected_with_cli_hint(): void
    {
        Config::set('backup.max_upload_mb', 1);

        $file = UploadedFile::fake()->create('gwt-backup-besar.zip', 2048, 'application/zip');

        $this->actingAs($this->admin())
            ->post(route('admin.backups.upload'), ['backup' => $file])
            ->assertSessionHasErrors('backup');

        $this->assertStringContainsString(
            'CLI',
            (string) session('errors')->first('backup')
        );
    }
}
