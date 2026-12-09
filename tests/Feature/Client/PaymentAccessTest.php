<?php

namespace Tests\Feature\Client;

use App\Models\Client;
use App\Models\DocumentType;
use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\ProjectVendorDocument;
use App\Models\User;
use App\Models\VendorService;
use App\Services\AssignmentService;
use App\Services\DocumentService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentAccessTest extends TestCase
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
     * @return array{0: Client, 1: Project, 2: ProjectVendor}
     */
    private function projectWithAssignment(?Client $client = null, string $price = '10000000.00'): array
    {
        $client ??= Client::factory()->create();
        $project = Project::factory()->for($client, 'client')->create();

        $service = VendorService::factory()->create([
            'nama_layanan' => 'Layanan Pembayaran Client E08 '.uniqid(),
        ]);

        $assignment = app(AssignmentService::class)->create($project, [
            'vendor_service_id' => $service->id_vendor_service,
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => $price,
            'jumlah_dp' => '0',
            'target_mulai' => now()->subDays(3)->toDateString(),
            'target_selesai' => now()->addDays(3)->toDateString(),
        ], $this->admin());

        return [$client, $project, $assignment];
    }

    private function document(ProjectVendor $assignment, string $name, bool $visible): ProjectVendorDocument
    {
        return app(DocumentService::class)->upload($assignment, [
            'jenis_dokumen_id' => DocumentType::where('nama_jenis', 'invoice')->firstOrFail()->id_jenis_dokumen,
            'nomor_dokumen' => 'INV-CLIENT-PAY-'.uniqid(),
            'tanggal_dokumen' => now()->toDateString(),
            'keterangan' => 'Bukti pembayaran client E08',
            'is_visible_to_client' => $visible ? 1 : 0,
        ], $this->admin(), UploadedFile::fake()->create($name, 16, 'application/pdf'));
    }

    public function test_client_sees_own_payment_statuses_recap_and_visible_proof_only(): void
    {
        [$client, $project, $assignment] = $this->projectWithAssignment();
        $service = app(PaymentService::class);
        $admin = $this->admin();

        $visibleProof = $this->document($assignment, 'bukti-visible-e08.pdf', true);
        $hiddenProof = $this->document($assignment, 'bukti-hidden-e08.pdf', false);

        $belum = $service->createTerm($assignment, [
            'termin_ke' => 1,
            'jumlah' => '1000000.00',
            'tanggal_jatuh_tempo' => now()->addDays(10)->toDateString(),
            'catatan' => 'CATATAN-INTERNAL-PAY-A',
        ], $admin);

        $sebagian = $service->createTerm($assignment, [
            'termin_ke' => 2,
            'jumlah' => '2000000.00',
            'tanggal_jatuh_tempo' => now()->addDays(10)->toDateString(),
            'catatan' => 'CATATAN-INTERNAL-PAY-B',
        ], $admin);

        $lunas = $service->createTerm($assignment, [
            'termin_ke' => 3,
            'jumlah' => '3000000.00',
            'tanggal_jatuh_tempo' => now()->subDay()->toDateString(),
        ], $admin);

        $jatuhTempo = $service->createTerm($assignment, [
            'termin_ke' => 4,
            'jumlah' => '4000000.00',
            'tanggal_jatuh_tempo' => now()->subDay()->toDateString(),
        ], $admin);

        $service->recordRealization($sebagian, [
            'jumlah_dibayar' => '500000.00',
            'tanggal_bayar' => now()->toDateString(),
            'metode' => 'Transfer BCA',
            'document_id' => $visibleProof->id_document,
        ], $admin);

        $service->recordRealization($lunas, [
            'jumlah_dibayar' => '3000000.00',
            'tanggal_bayar' => now()->toDateString(),
            'metode' => 'Transfer Mandiri',
            'document_id' => $hiddenProof->id_document,
        ], $admin);

        $this->actingAs($client->user)
            ->get(route('client.payments.index'))
            ->assertOk()
            ->assertSee('Pembayaran')
            ->assertSee($assignment->vendor->nama_vendor)
            ->assertSee('Termin 1')
            ->assertSee('Termin 2')
            ->assertSee('Termin 3')
            ->assertSee('Termin 4')
            ->assertSee('Belum Bayar')
            ->assertSee('Sebagian')
            ->assertSee('Lunas')
            ->assertSee('Jatuh Tempo')
            ->assertSee('client/documents/'.$visibleProof->id_document.'/download', false)
            ->assertDontSee('client/documents/'.$hiddenProof->id_document.'/download', false)
            ->assertDontSee('bukti-hidden-e08.pdf')
            ->assertDontSee('CATATAN-INTERNAL-PAY-A')
            ->assertDontSee('CATATAN-INTERNAL-PAY-B');

        $response = $this->get(route('client.state'))
            ->assertOk()
            ->assertHeaderContains('Cache-Control', 'no-store');

        $body = (string) $response->getContent();
        $state = json_decode($body, true);

        $projectState = collect($state['projects'])->firstWhere('id', (int) $project->id_project);
        $vendorState = collect($projectState['vendors'])->firstWhere('id', (int) $assignment->id_project_vendor);

        $this->assertSame('10000000.00', $projectState['rekap_pembayaran']['total_nilai']);
        $this->assertSame('3500000.00', $projectState['rekap_pembayaran']['total_dibayar']);
        $this->assertSame('6500000.00', $projectState['rekap_pembayaran']['sisa']);
        $this->assertSame(4, $projectState['rekap_pembayaran']['jumlah_termin']);

        $this->assertSame('10000000.00', $vendorState['rekap_pembayaran']['total_nilai']);
        $this->assertSame('3500000.00', $vendorState['rekap_pembayaran']['total_dibayar']);
        $this->assertSame('6500000.00', $vendorState['rekap_pembayaran']['sisa']);

        $payments = collect($vendorState['pembayaran'])->keyBy('termin_ke');

        $this->assertSame('belum_bayar', $payments[1]['status']);
        $this->assertSame('sebagian', $payments[2]['status']);
        $this->assertSame('lunas', $payments[3]['status']);
        $this->assertSame('jatuh_tempo', $payments[4]['status']);

        $this->assertSame('2000000.00', $payments[2]['jumlah']);
        $this->assertSame('500000.00', $payments[2]['dibayar']);
        $this->assertSame('1500000.00', $payments[2]['sisa']);
        $this->assertSame('bukti-visible-e08.pdf', $payments[2]['bukti']['nama_file']);
        $this->assertNull($payments[3]['bukti']);

        $this->assertArrayNotHasKey('catatan', $payments[1]);
        $this->assertStringNotContainsString('CATATAN-INTERNAL-PAY-A', $body);
        $this->assertStringNotContainsString('CATATAN-INTERNAL-PAY-B', $body);
        $this->assertStringNotContainsString('bukti-hidden-e08.pdf', $body);
        $this->assertStringNotContainsString('path_file', $body);
        $this->assertStringNotContainsString($visibleProof->path_file, $body);
        $this->assertStringNotContainsString($hiddenProof->path_file, $body);

        $this->assertSame('belum_bayar', $belum->fresh()->status->nama_status);
        $this->assertSame('sebagian', $sebagian->fresh()->status->nama_status);
        $this->assertSame('lunas', $lunas->fresh()->status->nama_status);
        $this->assertSame('jatuh_tempo', $jatuhTempo->fresh()->status->nama_status);
    }

    public function test_client_cannot_access_other_client_payments_or_write_endpoints(): void
    {
        [$clientA, $projectA, $assignmentA] = $this->projectWithAssignment(null, '10000000.00');
        [$clientB, $projectB, $assignmentB] = $this->projectWithAssignment(null, '7000000.00');

        $service = app(PaymentService::class);
        $admin = $this->admin();

        $service->createTerm($assignmentA, [
            'termin_ke' => 1,
            'jumlah' => '1000000.00',
            'tanggal_jatuh_tempo' => now()->addDays(10)->toDateString(),
        ], $admin);

        $service->createTerm($assignmentB, [
            'termin_ke' => 1,
            'jumlah' => '700000.00',
            'tanggal_jatuh_tempo' => now()->addDays(10)->toDateString(),
        ], $admin);

        $this->actingAs($clientA->user)
            ->get(route('client.payments.index'))
            ->assertOk()
            ->assertSee($assignmentA->vendor->nama_vendor)
            ->assertDontSee($assignmentB->vendor->nama_vendor);

        $bodyA = (string) $this->get(route('client.state'))->assertOk()->getContent();
        $this->assertStringNotContainsString($assignmentB->vendor->nama_vendor, $bodyA);
        $this->assertStringNotContainsString($projectB->nama_project, $bodyA);

        $this->actingAs($clientB->user)
            ->get(route('client.payments.index'))
            ->assertOk()
            ->assertSee($assignmentB->vendor->nama_vendor)
            ->assertDontSee($assignmentA->vendor->nama_vendor);

        $bodyB = (string) $this->get(route('client.state'))->assertOk()->getContent();
        $this->assertStringNotContainsString($assignmentA->vendor->nama_vendor, $bodyB);
        $this->assertStringNotContainsString($projectA->nama_project, $bodyB);

        $this->actingAs($clientA->user)
            ->get(route('admin.projects.assignments.payments.index', [$projectA, $assignmentA]))
            ->assertForbidden();

        $this->post(route('admin.projects.assignments.payments.store', [$projectA, $assignmentA]), [
            'termin_ke' => 2,
            'jumlah' => '1000000.00',
            'tanggal_jatuh_tempo' => now()->addDays(10)->toDateString(),
        ])->assertForbidden();

        $this->assertSame(1, $assignmentA->payments()->count());
        $this->assertFalse(Route::has('client.payments.store'));
        $this->assertFalse(Route::has('client.payments.update'));
        $this->assertFalse(Route::has('client.payments.destroy'));
    }
}
