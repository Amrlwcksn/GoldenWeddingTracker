<?php

namespace Tests\Feature\Client;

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
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class DocumentAccessTest extends TestCase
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

    /**
     * @return array{0: Project, 1: ProjectVendor, 2: Client}
     */
    private function projectWithAssignment(?Client $client = null): array
    {
        $client ??= Client::factory()->create();
        $project = Project::factory()->for($client, 'client')->create();

        $service = VendorService::factory()->create([
            'nama_layanan' => 'Layanan Dokumen Client E07',
        ]);

        $assignment = app(AssignmentService::class)->create($project, [
            'vendor_service_id' => $service->id_vendor_service,
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => '10000000.00',
            'jumlah_dp' => '0',
            'target_mulai' => now()->subDays(3)->toDateString(),
            'target_selesai' => now()->addDays(3)->toDateString(),
        ], $this->admin());

        return [$project, $assignment, $client];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'jenis_dokumen_id' => DocumentType::where('nama_jenis', 'kontrak')->firstOrFail()->id_jenis_dokumen,
            'nomor_dokumen' => 'KONTRAK-E07-001',
            'tanggal_dokumen' => '2026-02-01',
            'keterangan' => 'Dokumen untuk client E07',
            'is_visible_to_client' => 1,
        ], $overrides);
    }

    public function test_client_sees_only_visible_documents_and_downloads_with_short_lived_url(): void
    {
        [$project, $assignment, $client] = $this->projectWithAssignment();
        $service = app(DocumentService::class);
        $admin = $this->admin();

        $visible = $service->upload($assignment, $this->payload([
            'file' => UploadedFile::fake()->create('kontrak-visible.pdf', 24, 'application/pdf'),
        ]), $admin, UploadedFile::fake()->create('kontrak-visible.pdf', 24, 'application/pdf'));

        $hidden = $service->upload($assignment, $this->payload([
            'nomor_dokumen' => 'KONTRAK-E07-INTERNAL',
            'keterangan' => 'RAHASIA-INTERNAL-E07',
            'is_visible_to_client' => 0,
            'file' => UploadedFile::fake()->create('kontrak-internal.pdf', 24, 'application/pdf'),
        ]), $admin, UploadedFile::fake()->create('kontrak-internal.pdf', 24, 'application/pdf'));

        $this->actingAs($client->user)
            ->get(route('client.projects.assignments.documents', [$project, $assignment]))
            ->assertOk()
            ->assertSee('kontrak-visible.pdf')
            ->assertSee('Dokumen untuk client E07')
            ->assertSee('Terbaru')
            ->assertDontSee('kontrak-internal.pdf')
            ->assertDontSee('RAHASIA-INTERNAL-E07');

        $response = $this->get(route('client.state'))
            ->assertOk()
            ->assertHeaderContains('Cache-Control', 'no-store');

        $body = (string) $response->getContent();
        $state = json_decode($body, true);
        $vendorState = $state['projects'][0]['vendors'][0] ?? [];

        $this->assertCount(1, $vendorState['dokumen'] ?? []);
        $this->assertSame('kontrak-visible.pdf', $vendorState['dokumen'][0]['nama_file']);
        $this->assertSame(1, $vendorState['dokumen'][0]['versi']);
        $this->assertTrue($vendorState['dokumen'][0]['is_latest']);
        $this->assertStringContainsString(
            'client/documents/'.$visible->id_document.'/download',
            $vendorState['dokumen'][0]['url']
        );
        $this->assertStringNotContainsString('kontrak-internal.pdf', $body);
        $this->assertStringNotContainsString('RAHASIA-INTERNAL-E07', $body);
        $this->assertStringNotContainsString('path_file', $body);
        $this->assertStringNotContainsString($visible->path_file, $body);
        $this->assertStringNotContainsString($hidden->path_file, $body);

        $urls = app(DocumentDownloadUrl::class);

        $this->get($urls->client($visible))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->get($urls->client($hidden))->assertForbidden();
        $this->get(route('client.documents.download', $visible))->assertForbidden();
        $this->get($urls->client($visible).'&tamper=1')->assertForbidden();
        $this->get(URL::temporarySignedRoute('client.documents.download', now()->subMinute(), [
            'document' => $visible->id_document,
        ]))->assertForbidden();

        $service->archive($visible);

        $archivedBody = (string) $this->get(route('client.state'))->assertOk()->getContent();
        $this->assertStringNotContainsString('kontrak-visible.pdf', $archivedBody);
        $this->get($urls->client($visible))->assertNotFound();
    }

    public function test_client_cannot_access_other_client_documents_or_write_endpoints(): void
    {
        [$projectA, $assignmentA] = $this->projectWithAssignment();
        [$projectB, $assignmentB, $clientB] = $this->projectWithAssignment();

        $document = app(DocumentService::class)->upload($assignmentB, $this->payload([
            'file' => UploadedFile::fake()->create('kontrak-client-b.pdf', 24, 'application/pdf'),
        ]), $this->admin(), UploadedFile::fake()->create('kontrak-client-b.pdf', 24, 'application/pdf'));

        $urls = app(DocumentDownloadUrl::class);

        $this->actingAs($projectA->client->user)
            ->get(route('client.projects.assignments.documents', [$projectB, $assignmentB]))
            ->assertNotFound();

        $this->get($urls->client($document))->assertForbidden();

        $this->get(route('admin.projects.assignments.documents.index', [$projectA, $assignmentA]))
            ->assertForbidden();

        $this->get($urls->admin($projectB, $assignmentB, $document))->assertForbidden();

        $this->post(route('admin.projects.assignments.documents.store', [$projectA, $assignmentA]), $this->payload())
            ->assertForbidden();

        $this->assertSame(0, $assignmentA->documents()->count());
        $this->assertFalse(Route::has('client.projects.assignments.documents.store'));
        $this->assertFalse(Route::has('client.projects.assignments.documents.destroy'));
    }
}
