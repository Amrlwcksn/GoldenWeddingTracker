<?php

namespace Tests\Feature\Admin;

use App\Models\Client;
use App\Models\DocumentType;
use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\User;
use App\Models\VendorService;
use App\Services\AssignmentService;
use App\Services\DocumentService;
use App\Support\DocumentDownloadUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Storage::fake('local');
    }

    private function admin(): User
    {
        return User::where('email', config('gwt.admin.email'))->firstOrFail();
    }

    private function project(): Project
    {
        return Project::factory()->for(Client::factory(), 'client')->create();
    }

    private function assignment(Project $project): ProjectVendor
    {
        $service = VendorService::factory()->create([
            'nama_layanan' => 'Layanan Dokumen E07',
        ]);

        return app(AssignmentService::class)->create($project, [
            'vendor_service_id' => $service->id_vendor_service,
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => '10000000.00',
            'jumlah_dp' => '0',
            'target_mulai' => now()->subDays(3)->toDateString(),
            'target_selesai' => now()->addDays(3)->toDateString(),
        ], $this->admin());
    }

    private function type(string $nama): DocumentType
    {
        return DocumentType::where('nama_jenis', $nama)->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'jenis_dokumen_id' => $this->type('invoice')->id_jenis_dokumen,
            'nomor_dokumen' => 'INV-E07-001',
            'tanggal_dokumen' => '2026-01-10',
            'keterangan' => 'Invoice E07',
            'is_visible_to_client' => 1,
            'file' => UploadedFile::fake()->create('invoice-asli.pdf', 32, 'application/pdf'),
        ], $overrides);
    }

    public function test_admin_can_upload_validate_metadata_and_download_via_signed_url(): void
    {
        $project = $this->project();
        $assignment = $this->assignment($project);

        $this->actingAs($this->admin())
            ->get(route('admin.projects.assignments.documents.create', [$project, $assignment]))
            ->assertOk()
            ->assertSee('Unggah dokumen');

        $this->post(route('admin.projects.assignments.documents.store', [$project, $assignment]), $this->payload([
            'file' => UploadedFile::fake()->create('virus.exe', 10, 'application/octet-stream'),
        ]))->assertSessionHasErrors('file');

        config(['gwt.documents.max_file_size_kb' => 1]);

        $this->post(route('admin.projects.assignments.documents.store', [$project, $assignment]), $this->payload([
            'file' => UploadedFile::fake()->create('besar.pdf', 2048, 'application/pdf'),
        ]))->assertSessionHasErrors('file');

        config(['gwt.documents.max_file_size_kb' => 10240]);

        $this->assertSame(0, $assignment->documents()->count());

        $this->post(route('admin.projects.assignments.documents.store', [$project, $assignment]), $this->payload())
            ->assertRedirect(route('admin.projects.assignments.documents.index', [$project, $assignment]))
            ->assertSessionHas('success');

        $document = $assignment->documents()->firstOrFail();

        $this->assertDatabaseHas('project_vendor_documents', [
            'id_document' => $document->id_document,
            'project_vendor_id' => $assignment->id_project_vendor,
            'uploaded_by' => $this->admin()->id_user,
            'nama_file' => 'invoice-asli.pdf',
            'keterangan' => 'Invoice E07',
            'is_visible_to_client' => 1,
            'versi' => 1,
            'is_latest' => 1,
        ]);
        $this->assertStringStartsWith(
            'documents/'.$project->id_project.'/'.$assignment->id_project_vendor.'/',
            $document->path_file
        );
        $this->assertStringNotContainsString('invoice-asli.pdf', $document->path_file);
        Storage::disk('local')->assertExists($document->path_file);

        $this->get(route('admin.projects.assignments.documents.index', [$project, $assignment]))
            ->assertOk()
            ->assertSee('invoice-asli.pdf');

        $url = app(DocumentDownloadUrl::class)->admin($project, $assignment, $document);

        $this->get($url)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->get($url.'&tamper=1')->assertForbidden();
    }

    public function test_versioning_keeps_old_versions_and_recalculates_latest_on_archive_restore(): void
    {
        $project = $this->project();
        $assignment = $this->assignment($project);
        $service = app(DocumentService::class);
        $admin = $this->admin();

        $first = $service->upload($assignment, $this->payload(), $admin, UploadedFile::fake()->create('v1.pdf', 16, 'application/pdf'));
        $second = $service->upload($assignment, $this->payload([
            'keterangan' => 'Invoice revisi 1',
            'file' => UploadedFile::fake()->create('v2.pdf', 16, 'application/pdf'),
        ]), $admin, UploadedFile::fake()->create('v2.pdf', 16, 'application/pdf'));

        $this->assertSame(2, $assignment->documents()->count());
        $this->assertSame(1, (int) $first->fresh()->versi);
        $this->assertSame(2, (int) $second->fresh()->versi);
        $this->assertFalse((bool) $first->fresh()->is_latest);
        $this->assertTrue((bool) $second->fresh()->is_latest);
        Storage::disk('local')->assertExists($first->path_file);
        Storage::disk('local')->assertExists($second->path_file);

        $differentNumber = $service->upload($assignment, $this->payload([
            'nomor_dokumen' => 'INV-E07-002',
            'file' => UploadedFile::fake()->create('nomor-lain.pdf', 16, 'application/pdf'),
        ]), $admin, UploadedFile::fake()->create('nomor-lain.pdf', 16, 'application/pdf'));

        $differentType = $service->upload($assignment, $this->payload([
            'jenis_dokumen_id' => $this->type('kontrak')->id_jenis_dokumen,
            'file' => UploadedFile::fake()->create('jenis-lain.pdf', 16, 'application/pdf'),
        ]), $admin, UploadedFile::fake()->create('jenis-lain.pdf', 16, 'application/pdf'));

        $this->assertSame(1, (int) $differentNumber->versi);
        $this->assertSame(1, (int) $differentType->versi);

        $service->archive($second);

        $this->assertTrue($second->fresh()->trashed());
        $this->assertTrue((bool) $first->fresh()->is_latest);
        $this->assertFalse((bool) $second->fresh()->is_latest);
        Storage::disk('local')->assertExists($second->path_file);

        $service->restore($second);

        $this->assertFalse($second->fresh()->trashed());
        $this->assertTrue((bool) $second->fresh()->is_latest);
        $this->assertFalse((bool) $first->fresh()->is_latest);
    }

    public function test_admin_can_edit_limited_metadata_filter_archive_and_restore(): void
    {
        $project = $this->project();
        $assignment = $this->assignment($project);
        $service = app(DocumentService::class);
        $admin = $this->admin();

        $document = $service->upload($assignment, $this->payload(), $admin, UploadedFile::fake()->create('invoice-asli.pdf', 16, 'application/pdf'));

        $this->actingAs($admin)
            ->get(route('admin.projects.assignments.documents.edit', [$project, $assignment, $document]))
            ->assertOk()
            ->assertSee('Edit metadata dokumen');

        $jenisId = (int) $document->jenis_dokumen_id;
        $nomor = $document->nomor_dokumen;
        $versi = (int) $document->versi;

        $this->put(route('admin.projects.assignments.documents.update', [$project, $assignment, $document]), [
            'tanggal_dokumen' => '2026-01-15',
            'keterangan' => 'Keterangan sudah diubah',
            'is_visible_to_client' => 0,
        ])->assertRedirect(route('admin.projects.assignments.documents.index', [$project, $assignment]))
            ->assertSessionHas('success');

        $document->refresh();

        $this->assertSame('2026-01-15', $document->tanggal_dokumen->toDateString());
        $this->assertSame('Keterangan sudah diubah', $document->keterangan);
        $this->assertFalse((bool) $document->is_visible_to_client);
        $this->assertSame($jenisId, (int) $document->jenis_dokumen_id);
        $this->assertSame($nomor, $document->nomor_dokumen);
        $this->assertSame($versi, (int) $document->versi);

        $this->get(route('admin.projects.assignments.documents.index', [$project, $assignment]).'?jenis_dokumen_id='.$jenisId.'&dari=2026-01-01&sampai=2026-01-31&latest=1')
            ->assertOk()
            ->assertSee('Keterangan sudah diubah');

        $this->delete(route('admin.projects.assignments.documents.destroy', [$project, $assignment, $document]))
            ->assertRedirect(route('admin.projects.assignments.documents.index', [$project, $assignment]));

        $this->get(route('admin.projects.assignments.documents.index', [$project, $assignment]))
            ->assertOk()
            ->assertDontSee('invoice-asli.pdf');

        $this->get(route('admin.projects.assignments.documents.index', [$project, $assignment, 'arsip' => 1]))
            ->assertOk()
            ->assertSee('invoice-asli.pdf');

        $this->patch(route('admin.projects.assignments.documents.restore', [$project, $assignment, $document]))
            ->assertRedirect(route('admin.projects.assignments.documents.index', [$project, $assignment]));

        $this->get(route('admin.projects.assignments.documents.index', [$project, $assignment]))
            ->assertOk()
            ->assertSee('invoice-asli.pdf');
    }
}
