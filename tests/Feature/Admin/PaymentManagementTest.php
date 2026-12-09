<?php

namespace Tests\Feature\Admin;

use App\Models\Client;
use App\Models\DocumentType;
use App\Models\PaymentStatus;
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
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentManagementTest extends TestCase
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

    private function assignment(Project $project, array $overrides = []): ProjectVendor
    {
        $service = VendorService::factory()->create([
            'nama_layanan' => 'Layanan Pembayaran E08 '.uniqid(),
        ]);

        return app(AssignmentService::class)->create($project, array_merge([
            'vendor_service_id' => $service->id_vendor_service,
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => '10000000.00',
            'jumlah_dp' => '0',
            'target_mulai' => now()->subDays(3)->toDateString(),
            'target_selesai' => now()->addDays(3)->toDateString(),
        ], $overrides), $this->admin());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function termPayload(array $overrides = []): array
    {
        return array_merge([
            'termin_ke' => 1,
            'jumlah' => '1000000.00',
            'tanggal_jatuh_tempo' => now()->addDays(10)->toDateString(),
            'catatan' => 'CATATAN-INTERNAL-PAY',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function realizationPayload(array $overrides = []): array
    {
        return array_merge([
            'jumlah_dibayar' => '250000.00',
            'tanggal_bayar' => now()->toDateString(),
            'metode' => 'Transfer BCA',
            'catatan' => 'Realisasi E08',
        ], $overrides);
    }

    private function document(ProjectVendor $assignment, string $name, bool $visible = true): ProjectVendorDocument
    {
        return app(DocumentService::class)->upload($assignment, [
            'jenis_dokumen_id' => DocumentType::where('nama_jenis', 'invoice')->firstOrFail()->id_jenis_dokumen,
            'nomor_dokumen' => 'INV-PAY-'.uniqid(),
            'tanggal_dokumen' => now()->toDateString(),
            'keterangan' => 'Bukti pembayaran E08',
            'is_visible_to_client' => $visible ? 1 : 0,
        ], $this->admin(), UploadedFile::fake()->create($name, 16, 'application/pdf'));
    }

    public function test_admin_can_create_update_validate_and_void_terms(): void
    {
        $project = $this->project();
        $assignment = $this->assignment($project);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.projects.assignments.payments.create', [$project, $assignment]))
            ->assertOk()
            ->assertSee('Termin pembayaran baru')
            ->assertDontSee('name="status_pembayaran_id"', false);

        $this->post(route('admin.projects.assignments.payments.store', [$project, $assignment]), $this->termPayload())
            ->assertRedirect(route('admin.projects.assignments.payments.index', [$project, $assignment]))
            ->assertSessionHas('success');

        $payment = $assignment->payments()->firstOrFail();

        $this->assertDatabaseHas('project_vendor_payments', [
            'id_payment' => $payment->id_payment,
            'project_vendor_id' => $assignment->id_project_vendor,
            'termin_ke' => 1,
            'jumlah' => '1000000.00',
            'jumlah_dibayar' => '0.00',
            'catatan' => 'CATATAN-INTERNAL-PAY',
            'created_by' => $admin->id_user,
            'updated_by' => $admin->id_user,
        ]);
        $this->assertSame('belum_bayar', $payment->fresh()->status->nama_status);

        $this->post(route('admin.projects.assignments.payments.store', [$project, $assignment]), $this->termPayload())
            ->assertSessionHasErrors('termin_ke');

        $this->post(route('admin.projects.assignments.payments.store', [$project, $assignment]), $this->termPayload([
            'termin_ke' => 2,
            'jumlah' => '-1',
        ]))->assertSessionHasErrors('jumlah');

        $this->post(route('admin.projects.assignments.payments.store', [$project, $assignment]), $this->termPayload([
            'termin_ke' => 2,
            'jumlah' => '1e3',
        ]))->assertSessionHasErrors('jumlah');

        $this->post(route('admin.projects.assignments.payments.store', [$project, $assignment]), $this->termPayload([
            'termin_ke' => 2,
            'tanggal_jatuh_tempo' => 'bukan-tanggal',
        ]))->assertSessionHasErrors('tanggal_jatuh_tempo');

        $this->post(route('admin.projects.assignments.payments.store', [$project, $assignment]), $this->termPayload([
            'termin_ke' => 2,
            'jumlah' => '2000000.00',
        ]))->assertRedirect(route('admin.projects.assignments.payments.index', [$project, $assignment]));

        $this->get(route('admin.projects.assignments.payments.index', [$project, $assignment]))
            ->assertOk()
            ->assertSee('Termin 1')
            ->assertSee('Termin 2')
            ->assertSee('CATATAN-INTERNAL-PAY')
            ->assertSee('Belum Bayar');

        $this->get(route('admin.projects.assignments.payments.edit', [$project, $assignment, $payment]))
            ->assertOk()
            ->assertSee('Catat realisasi pembayaran')
            ->assertSee('Void termin')
            ->assertDontSee('name="status_pembayaran_id"', false);

        $this->put(route('admin.projects.assignments.payments.update', [$project, $assignment, $payment]), $this->termPayload([
            'jumlah' => '1500000.00',
            'tanggal_jatuh_tempo' => now()->addDays(20)->toDateString(),
        ]))->assertRedirect(route('admin.projects.assignments.payments.index', [$project, $assignment]));

        $payment->refresh();
        $this->assertSame('1500000.00', $payment->jumlah);
        $this->assertSame(now()->addDays(20)->toDateString(), $payment->tanggal_jatuh_tempo->toDateString());

        $this->delete(route('admin.projects.assignments.payments.destroy', [$project, $assignment, $payment]), [
            'alasan' => 'Termin duplikat',
        ])->assertRedirect(route('admin.projects.assignments.payments.index', [$project, $assignment]));

        $this->assertTrue($payment->fresh()->trashed());
        $this->assertStringContainsString('[VOID] Termin duplikat', (string) $payment->fresh()->catatan);
        $this->assertSame($admin->id_user, (int) $payment->fresh()->updated_by);

        $this->get(route('admin.projects.assignments.payments.index', [$project, $assignment]))
            ->assertOk()
            ->assertDontSee('Termin 1')
            ->assertSee('Termin 2');
    }

    public function test_realization_is_cumulative_and_status_follows_priority(): void
    {
        $project = $this->project();
        $assignment = $this->assignment($project);
        $service = app(PaymentService::class);
        $admin = $this->admin();

        $future = now()->addDays(10)->toDateString();
        $past = now()->subDay()->toDateString();

        $belum = $service->createTerm($assignment, [
            'termin_ke' => 1,
            'jumlah' => '1000000.00',
            'tanggal_jatuh_tempo' => $future,
        ], $admin);

        $jatuhTempo = $service->createTerm($assignment, [
            'termin_ke' => 2,
            'jumlah' => '2000000.00',
            'tanggal_jatuh_tempo' => $past,
        ], $admin);

        $sebagian = $service->createTerm($assignment, [
            'termin_ke' => 3,
            'jumlah' => '3000000.00',
            'tanggal_jatuh_tempo' => $future,
        ], $admin);

        $jatuhTempoSebagian = $service->createTerm($assignment, [
            'termin_ke' => 4,
            'jumlah' => '4000000.00',
            'tanggal_jatuh_tempo' => $past,
        ], $admin);

        $lunasLewatTempo = $service->createTerm($assignment, [
            'termin_ke' => 5,
            'jumlah' => '5000000.00',
            'tanggal_jatuh_tempo' => $past,
        ], $admin);

        $this->actingAs($admin);

        $this->patch(route('admin.projects.assignments.payments.realization', [$project, $assignment, $sebagian]), $this->realizationPayload([
            'jumlah_dibayar' => '1e3',
        ]))->assertSessionHasErrors('jumlah_dibayar');

        $this->patch(route('admin.projects.assignments.payments.realization', [$project, $assignment, $sebagian]), $this->realizationPayload([
            'jumlah_dibayar' => '1000000.00',
        ]))->assertRedirect(route('admin.projects.assignments.payments.index', [$project, $assignment]));

        $this->patch(route('admin.projects.assignments.payments.realization', [$project, $assignment, $jatuhTempoSebagian]), $this->realizationPayload([
            'jumlah_dibayar' => '1000000.00',
        ]))->assertRedirect(route('admin.projects.assignments.payments.index', [$project, $assignment]));

        $this->patch(route('admin.projects.assignments.payments.realization', [$project, $assignment, $lunasLewatTempo]), $this->realizationPayload([
            'jumlah_dibayar' => '5000000.00',
        ]))->assertRedirect(route('admin.projects.assignments.payments.index', [$project, $assignment]));

        $this->assertSame('belum_bayar', $belum->fresh()->status->nama_status);
        $this->assertSame('jatuh_tempo', $jatuhTempo->fresh()->status->nama_status);
        $this->assertSame('sebagian', $sebagian->fresh()->status->nama_status);
        $this->assertSame('jatuh_tempo', $jatuhTempoSebagian->fresh()->status->nama_status);
        $this->assertSame('lunas', $lunasLewatTempo->fresh()->status->nama_status);

        $this->assertDatabaseHas('project_vendor_payments', [
            'id_payment' => $sebagian->id_payment,
            'jumlah_dibayar' => '1000000.00',
            'metode' => 'Transfer BCA',
        ]);

        $this->patch(route('admin.projects.assignments.payments.realization', [$project, $assignment, $sebagian]), $this->realizationPayload([
            'jumlah_dibayar' => '3000001.00',
        ]))->assertSessionHasErrors('jumlah_dibayar');

        $this->patch(route('admin.projects.assignments.payments.realization', [$project, $assignment, $sebagian]), $this->realizationPayload([
            'jumlah_dibayar' => '3000000.00',
        ]))->assertRedirect(route('admin.projects.assignments.payments.index', [$project, $assignment]));

        $this->assertSame('lunas', $sebagian->fresh()->status->nama_status);

        $this->patch(route('admin.projects.assignments.payments.realization', [$project, $assignment, $sebagian]), $this->realizationPayload([
            'jumlah_dibayar' => '500000.00',
        ]))->assertRedirect(route('admin.projects.assignments.payments.index', [$project, $assignment]));

        $this->assertSame('500000.00', $sebagian->fresh()->jumlah_dibayar);
        $this->assertSame('sebagian', $sebagian->fresh()->status->nama_status);
    }

    public function test_proof_document_must_belong_to_assignment_and_is_linked(): void
    {
        $project = $this->project();
        $assignment = $this->assignment($project);
        $otherProject = $this->project();
        $otherAssignment = $this->assignment($otherProject);

        $document = $this->document($assignment, 'bukti-transfer-e08.pdf');
        $foreignDocument = $this->document($otherAssignment, 'bukti-transfer-lain.pdf');

        $this->actingAs($this->admin());

        $this->post(route('admin.projects.assignments.payments.store', [$project, $assignment]), $this->termPayload())
            ->assertRedirect(route('admin.projects.assignments.payments.index', [$project, $assignment]));

        $payment = $assignment->payments()->firstOrFail();

        $this->patch(route('admin.projects.assignments.payments.realization', [$project, $assignment, $payment]), $this->realizationPayload([
            'jumlah_dibayar' => '250000.00',
            'document_id' => $foreignDocument->id_document,
        ]))->assertSessionHasErrors('document_id');

        $this->patch(route('admin.projects.assignments.payments.realization', [$project, $assignment, $payment]), $this->realizationPayload([
            'jumlah_dibayar' => '250000.00',
            'document_id' => $document->id_document,
        ]))->assertRedirect(route('admin.projects.assignments.payments.index', [$project, $assignment]));

        $this->assertSame($document->id_document, (int) $payment->fresh()->document_id);

        $this->get(route('admin.projects.assignments.payments.index', [$project, $assignment]))
            ->assertOk()
            ->assertSee('bukti-transfer-e08.pdf')
            ->assertSee('documents/'.$document->id_document.'/download', false);
    }

    public function test_recap_uses_agreed_price_and_status_cannot_be_set_manually(): void
    {
        $project = $this->project();
        $assignment = $this->assignment($project);
        $service = app(PaymentService::class);
        $admin = $this->admin();

        $first = $service->createTerm($assignment, [
            'termin_ke' => 1,
            'jumlah' => '3000000.00',
            'tanggal_jatuh_tempo' => now()->addDays(10)->toDateString(),
        ], $admin);

        $service->createTerm($assignment, [
            'termin_ke' => 2,
            'jumlah' => '2000000.00',
            'tanggal_jatuh_tempo' => now()->addDays(20)->toDateString(),
        ], $admin);

        $service->recordRealization($first, [
            'jumlah_dibayar' => '1000000.00',
            'tanggal_bayar' => now()->toDateString(),
            'metode' => 'Transfer BCA',
        ], $admin);

        $this->actingAs($admin)
            ->get(route('admin.projects.assignments.payments.index', [$project, $assignment]))
            ->assertOk()
            ->assertSee('10.000.000')
            ->assertSee('1.000.000')
            ->assertSee('9.000.000')
            ->assertSee('Sebagian');

        $lunasStatusId = PaymentStatus::where('nama_status', 'lunas')->firstOrFail()->id_status;

        $this->put(route('admin.projects.assignments.payments.update', [$project, $assignment, $first]), $this->termPayload([
            'jumlah' => '3000000.00',
            'status_pembayaran_id' => $lunasStatusId,
        ]))->assertRedirect(route('admin.projects.assignments.payments.index', [$project, $assignment]));

        $this->assertSame('sebagian', $first->fresh()->status->nama_status);
        $this->assertSame('1000000.00', $first->fresh()->jumlah_dibayar);
    }
}
