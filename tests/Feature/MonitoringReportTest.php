<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\DocumentType;
use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\ProjectVendorDocument;
use App\Models\ProjectVendorPayment;
use App\Models\User;
use App\Models\VendorProgressUpdate;
use App\Models\VendorService;
use App\Services\AssignmentService;
use App\Services\DocumentService;
use App\Services\MonitoringService;
use App\Services\PaymentService;
use App\Services\ProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MonitoringReportTest extends TestCase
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
     * @return array{0: Client, 1: Project}
     */
    private function clientProject(string $name): array
    {
        $client = Client::factory()->create([
            'nama_lengkap' => 'Client '.$name,
        ]);
        $project = Project::factory()->for($client, 'client')->create([
            'nama_project' => $name,
        ]);

        return [$client, $project];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function assignment(
        Project $project,
        string $serviceName,
        string $price = '10000000.00',
        array $overrides = []
    ): ProjectVendor {
        $service = VendorService::factory()->create([
            'nama_layanan' => $serviceName,
        ]);

        return app(AssignmentService::class)->create($project, array_merge([
            'vendor_service_id' => $service->id_vendor_service,
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => $price,
            'jumlah_dp' => '0',
            'target_mulai' => now()->subDays(3)->toDateString(),
            'target_selesai' => now()->addDays(3)->toDateString(),
        ], $overrides), $this->admin());
    }

    private function progress(
        ProjectVendor $assignment,
        string $value,
        bool $visible = true,
        ?string $internal = null,
        ?string $judul = null
    ): VendorProgressUpdate {
        return app(ProgressService::class)->record($assignment, [
            'judul_update' => $judul ?? 'Update E09 '.uniqid(),
            'deskripsi' => 'Ringkasan update E09.',
            'progress_baru' => $value,
            'status_pekerjaan' => bccomp($value, '100', 2) >= 0 ? 'selesai' : 'proses',
            'is_visible' => $visible ? 1 : 0,
            'catatan_internal' => $internal,
        ], $this->admin());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function term(ProjectVendor $assignment, array $overrides = []): ProjectVendorPayment
    {
        return app(PaymentService::class)->createTerm($assignment, array_merge([
            'termin_ke' => 1,
            'jumlah' => '1000000.00',
            'tanggal_jatuh_tempo' => now()->addDays(10)->toDateString(),
            'catatan' => 'CATATAN-INTERNAL-E09',
        ], $overrides), $this->admin());
    }

    private function document(ProjectVendor $assignment, string $name, bool $visible): ProjectVendorDocument
    {
        return app(DocumentService::class)->upload($assignment, [
            'jenis_dokumen_id' => DocumentType::where('nama_jenis', 'invoice')->firstOrFail()->id_jenis_dokumen,
            'nomor_dokumen' => 'DOC-E09-'.uniqid(),
            'tanggal_dokumen' => now()->toDateString(),
            'keterangan' => 'Dokumen E09',
            'is_visible_to_client' => $visible ? 1 : 0,
        ], $this->admin(), UploadedFile::fake()->create($name, 16, 'application/pdf'));
    }

    public function test_admin_kpi_dashboard_match_visible_progress_and_payment_realization(): void
    {
        [, $project] = $this->clientProject('Project KPI E09 '.uniqid());
        $assignment = $this->assignment($project, 'Layanan KPI E09 '.uniqid());

        $this->progress($assignment, '40.00');
        $this->progress($assignment, '90.00', false, 'RAHASIA-INTERNAL-E09');

        $paid = $this->term($assignment, [
            'jumlah' => '1000000.00',
            'tanggal_jatuh_tempo' => now()->subDay()->toDateString(),
        ]);
        app(PaymentService::class)->recordRealization($paid, [
            'jumlah_dibayar' => '250000.00',
            'tanggal_bayar' => now()->toDateString(),
            'metode' => 'Transfer BCA',
        ], $this->admin());

        $kpi = app(MonitoringService::class)->adminKpi();

        $this->assertSame('10000000.00', $kpi['total_nilai']);
        $this->assertSame('250000.00', $kpi['total_dibayar']);
        $this->assertSame('9750000.00', $kpi['sisa']);
        $this->assertSame(40.0, $kpi['rata_progress']);
        $this->assertSame(1, $kpi['active_projects']);

        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Nilai assignment')
            ->assertSee('Rp 10.000.000')
            ->assertSee('Rp 250.000')
            ->assertSee('Rp 9.750.000')
            ->assertSee('Grafik progres project')
            ->assertSee('Aktivitas terbaru')
            ->assertSee('Pembayaran jatuh tempo')
            ->assertSee('Termin 1')
            ->assertDontSee('RAHASIA-INTERNAL-E09')
            ->assertDontSee('CATATAN-INTERNAL-E09');
    }

    public function test_client_dashboard_kpi_uses_visible_progress_and_only_own_project(): void
    {
        [$clientA, $projectA] = $this->clientProject('Project A E09 '.uniqid());
        [, $projectB] = $this->clientProject('Project B E09 '.uniqid());

        $assignmentA = $this->assignment($projectA, 'Layanan A E09 '.uniqid());
        $assignmentB = $this->assignment($projectB, 'Layanan B E09 '.uniqid(), '99000000.00');

        $this->progress($assignmentA, '40.00');
        $this->progress($assignmentA, '90.00', false, 'RAHASIA-INTERNAL-E09');
        $this->progress($assignmentB, '75.00');

        $paid = $this->term($assignmentA, ['jumlah' => '1000000.00']);
        app(PaymentService::class)->recordRealization($paid, [
            'jumlah_dibayar' => '250000.00',
            'tanggal_bayar' => now()->toDateString(),
            'metode' => 'Transfer BCA',
        ], $this->admin());

        $kpi = app(MonitoringService::class)->clientKpi($clientA);

        $this->assertSame(1, $kpi['total_project']);
        $this->assertSame(40.0, $kpi['rata_progress']);
        $this->assertSame('10000000.00', $kpi['total_nilai']);
        $this->assertSame('250000.00', $kpi['total_dibayar']);
        $this->assertSame('9750000.00', $kpi['sisa']);

        $this->actingAs($clientA->user)
            ->get(route('client.dashboard'))
            ->assertOk()
            ->assertSee($projectA->nama_project)
            ->assertSee('Rp 9.750.000')
            ->assertSee('40,0%')
            ->assertSee('Progres vendor')
            ->assertSee('Kabar terbaru')
            ->assertDontSee($projectB->nama_project)
            ->assertDontSee('Rp 99.000.000')
            ->assertDontSee('RAHASIA-INTERNAL-E09')
            ->assertDontSee('CATATAN-INTERNAL-E09');
    }

    public function test_admin_reports_show_filtered_rows_and_export_csv_and_pdf(): void
    {
        [, $projectA] = $this->clientProject('Project Laporan A '.uniqid());
        [, $projectB] = $this->clientProject('Project Laporan B '.uniqid());

        $assignmentA = $this->assignment($projectA, 'Layanan Laporan A '.uniqid());
        $this->assignment($projectB, 'Layanan Laporan B '.uniqid());

        $this->term($assignmentA, [
            'jumlah' => '2500000.00',
            'tanggal_jatuh_tempo' => now()->addDays(5)->toDateString(),
        ]);

        $filters = [
            'jenis' => 'pembayaran',
            'project_id' => $projectA->id_project,
        ];

        $this->actingAs($this->admin())
            ->get(route('admin.reports.index', $filters))
            ->assertOk()
            ->assertSee('Laporan & Monitoring')
            ->assertSee('Rekap Pembayaran')
            ->assertSee($projectA->nama_project)
            ->assertSee('Rp 2.500.000');

        $csv = $this->get(route('admin.reports.export', $filters + ['format' => 'csv']))
            ->assertOk()
            ->assertHeaderContains('Content-Type', 'text/csv')
            ->assertHeaderContains('Content-Disposition', 'attachment; filename="laporan-pembayaran-');

        $content = $csv->streamedContent();
        $this->assertStringContainsString('Nilai Termin', $content);
        $this->assertStringContainsString($projectA->nama_project, $content);
        $this->assertStringNotContainsString($projectB->nama_project, $content);

        $pdf = $this->get(route('admin.reports.export', $filters + ['format' => 'pdf']))
            ->assertOk()
            ->assertHeaderContains('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', (string) $pdf->getContent());

        $this->get(route('admin.reports.export', ['format' => 'xlsx']))
            ->assertRedirect()
            ->assertSessionHasErrors('format');
    }

    public function test_csv_export_neutralizes_formula_injection_prefixes(): void
    {
        [, $project] = $this->clientProject('-INJECT-E09');
        $this->assignment($project, 'Layanan Formula E09 '.uniqid());

        $content = $this->actingAs($this->admin())
            ->get(route('admin.reports.export', [
                'jenis' => 'progres',
                'project_id' => $project->id_project,
                'format' => 'csv',
            ]))
            ->assertOk()
            ->streamedContent();

        // Nilai berawalan '-' harus diawali apostrof agar tidak dieksekusi sebagai formula.
        $this->assertStringContainsString("'-INJECT-E09", $content);
        $this->assertStringNotContainsString("\n-INJECT-E09", $content);
    }

    public function test_reports_honor_search_vendor_and_date_filters(): void
    {
        [, $projectA] = $this->clientProject('Project Filter A '.uniqid());
        [, $projectB] = $this->clientProject('Project Filter B '.uniqid());

        $serviceName = 'Layanan Filter E09 '.uniqid();
        $assignmentA = $this->assignment($projectA, $serviceName);
        $assignmentB = $this->assignment($projectB, 'Layanan Lain E09 '.uniqid());

        $this->progress($assignmentA, '30.00');
        $this->progress($assignmentB, '60.00');

        $this->actingAs($this->admin());

        $bySearch = $this->get(route('admin.reports.export', [
            'jenis' => 'progres',
            'q' => $serviceName,
            'format' => 'csv',
        ]))->assertOk()->streamedContent();

        $this->assertStringContainsString($serviceName, $bySearch);
        $this->assertStringNotContainsString($projectB->nama_project, $bySearch);

        $byVendor = $this->get(route('admin.reports.export', [
            'jenis' => 'progres',
            'vendor_id' => $assignmentA->vendor_id,
            'format' => 'csv',
        ]))->assertOk()->streamedContent();

        $this->assertStringContainsString($projectA->nama_project, $byVendor);
        $this->assertStringNotContainsString($projectB->nama_project, $byVendor);

        $byDate = $this->get(route('admin.reports.export', [
            'jenis' => 'progres',
            'dari' => now()->addDay()->toDateString(),
            'format' => 'csv',
        ]))->assertOk()->streamedContent();

        $this->assertStringNotContainsString($projectA->nama_project, $byDate);
        $this->assertStringNotContainsString($projectB->nama_project, $byDate);
    }

    public function test_client_reports_are_scoped_to_own_project_and_never_expose_internal_data(): void
    {
        [$clientA, $projectA] = $this->clientProject('Project Client A '.uniqid());
        [, $projectB] = $this->clientProject('Project Rahasia Client B '.uniqid());

        $assignmentA = $this->assignment($projectA, 'Layanan Client A '.uniqid());
        $this->assignment($projectB, 'Layanan Client B '.uniqid());

        $this->progress($assignmentA, '40.00');
        $this->progress($assignmentA, '90.00', false, 'RAHASIA-INTERNAL-E09');
        $this->document($assignmentA, 'dokumen-visible-e09.pdf', true);
        $this->document($assignmentA, 'dokumen-internal-e09.pdf', false);
        $this->term($assignmentA, ['jumlah' => '1500000.00']);

        $this->actingAs($clientA->user)
            ->get(route('client.reports.index', ['jenis' => 'dokumen']))
            ->assertOk()
            ->assertSee('dokumen-visible-e09.pdf')
            ->assertSee($projectA->nama_project)
            ->assertDontSee('dokumen-internal-e09.pdf')
            ->assertDontSee($projectB->nama_project)
            ->assertDontSee('RAHASIA-INTERNAL-E09')
            ->assertDontSee('CATATAN-INTERNAL-E09');

        $this->get(route('client.reports.index', ['jenis' => 'progres']))
            ->assertOk()
            ->assertSee('40,0%')
            ->assertSee($assignmentA->vendor->nama_vendor)
            ->assertDontSee($projectB->nama_project)
            ->assertDontSee('90,0%');

        $csv = $this->get(route('client.reports.export', [
            'jenis' => 'dokumen',
            'format' => 'csv',
        ]))->assertOk()
            ->assertHeaderContains('Content-Type', 'text/csv');

        $content = $csv->streamedContent();
        $this->assertStringContainsString('dokumen-visible-e09.pdf', $content);
        $this->assertStringNotContainsString('dokumen-internal-e09.pdf', $content);
        $this->assertStringNotContainsString($projectB->nama_project, $content);
        $this->assertStringNotContainsString('CATATAN-INTERNAL-E09', $content);

        $pdf = $this->get(route('client.reports.export', [
            'jenis' => 'progres',
            'format' => 'pdf',
        ]))->assertOk()
            ->assertHeaderContains('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', (string) $pdf->getContent());
    }

    public function test_overdue_report_uses_visible_progress_and_client_scope(): void
    {
        $yesterday = now()->subDay()->toDateString();

        [$clientA, $projectA] = $this->clientProject('Project Terlambat A '.uniqid());
        [, $projectB] = $this->clientProject('Project Terlambat B '.uniqid());

        $assignmentA = $this->assignment($projectA, 'Layanan Terlambat A '.uniqid(), '10000000.00', [
            'target_selesai' => $yesterday,
        ]);
        $assignmentB = $this->assignment($projectB, 'Layanan Terlambat B '.uniqid(), '99000000.00', [
            'target_selesai' => $yesterday,
        ]);

        $this->progress($assignmentA, '40.00');
        $this->progress($assignmentA, '90.00', false, 'RAHASIA-INTERNAL-E09');
        $this->progress($assignmentB, '55.00');

        $this->actingAs($clientA->user)
            ->get(route('client.reports.index', ['jenis' => 'terlambat']))
            ->assertOk()
            ->assertSee($projectA->nama_project)
            ->assertSee('40,0%')
            ->assertDontSee($projectB->nama_project)
            ->assertDontSee('90,0%')
            ->assertDontSee('RAHASIA-INTERNAL-E09');

        $this->actingAs($this->admin())
            ->get(route('admin.reports.index', ['jenis' => 'terlambat']))
            ->assertOk()
            ->assertSee($projectA->nama_project)
            ->assertSee($projectB->nama_project)
            ->assertSee('40,0%')
            ->assertSee('55,0%')
            ->assertDontSee('RAHASIA-INTERNAL-E09');
    }

    public function test_client_report_validation_blocks_other_projects_invalid_input_and_admin_routes(): void
    {
        [$clientA] = $this->clientProject('Project Validator A '.uniqid());
        [, $projectB] = $this->clientProject('Project Validator B '.uniqid());

        $this->actingAs($clientA->user)
            ->get(route('client.reports.index', ['project_id' => $projectB->id_project]))
            ->assertRedirect()
            ->assertSessionHasErrors('project_id');

        $this->get(route('client.reports.index', ['jenis' => 'tidak-ada']))
            ->assertRedirect()
            ->assertSessionHasErrors('jenis');

        $this->get(route('client.reports.index', ['dari' => '2026-10-10', 'sampai' => '2026-01-01']))
            ->assertRedirect()
            ->assertSessionHasErrors('sampai');

        $this->get(route('client.reports.export', ['format' => 'xlsx']))
            ->assertRedirect()
            ->assertSessionHasErrors('format');

        $this->get(route('admin.reports.index'))->assertForbidden();
        $this->get(route('admin.reports.export', ['format' => 'csv']))->assertForbidden();
    }

    public function test_activity_feed_is_derived_from_transactions_limited_and_sorted(): void
    {
        $this->assertFalse(Schema::hasTable('activities'));

        [, $project] = $this->clientProject('Project Feed E09 '.uniqid());
        $assignment = $this->assignment($project, 'Layanan Feed E09 '.uniqid());

        for ($i = 1; $i <= 12; $i++) {
            $label = 'Aktivitas A'.str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $update = $this->progress($assignment, (string) $i, true, null, $label);
            VendorProgressUpdate::whereKey($update->getKey())
                ->update(['created_at' => now()->subMinutes(20 - $i)]);
        }

        $feed = app(MonitoringService::class)->activityFeed([], null, 5);

        $this->assertCount(5, $feed);
        $this->assertSame('Update progres: Aktivitas A12', $feed->first()['judul']);
        $this->assertStringNotContainsString('Aktivitas A07', (string) json_encode($feed->all()));

        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Aktivitas A12')
            ->assertDontSee('Aktivitas A01');
    }
}
