<?php

namespace Tests\Feature\Admin;

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorService;
use App\Services\AssignmentService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AssignmentManageAndCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    private function admin(): User
    {
        return User::where('email', config('gwt.admin.email'))->firstOrFail();
    }

    public function test_admin_project_show_displays_involved_vendors_in_catalog_cards_with_manage_link(): void
    {
        $admin = $this->admin();
        $client = Client::factory()->create();
        $project = Project::factory()->for($client, 'client')->create();
        $vendor = Vendor::factory()->create(['nama_vendor' => 'Dekorasi Katalog Indah']);
        $service = VendorService::factory()->for($vendor, 'vendor')->create(['nama_layanan' => 'Paket Pelaminan']);

        $assignment = app(AssignmentService::class)->create($project, [
            'vendor_service_id' => $service->id_vendor_service,
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => '15000000.00',
            'jumlah_dp' => '5000000.00',
            'target_mulai' => now()->toDateString(),
            'target_selesai' => now()->addDays(10)->toDateString(),
        ], $admin);

        $this->actingAs($admin)
            ->get(route('admin.projects.show', $project))
            ->assertOk()
            ->assertSee('Dekorasi Katalog Indah')
            ->assertSee('Paket Pelaminan')
            ->assertSee('Kelola Progres & Bayar')
            ->assertSee(route('admin.projects.assignments.manage', [$project, $assignment]));
    }

    public function test_admin_can_update_progress_and_payment_separately_on_unified_manage_page(): void
    {
        $admin = $this->admin();
        $client = Client::factory()->create();
        $project = Project::factory()->for($client, 'client')->create();
        $vendor = Vendor::factory()->create(['nama_vendor' => 'Catering Utama']);
        $service = VendorService::factory()->for($vendor, 'vendor')->create();

        $assignment = app(AssignmentService::class)->create($project, [
            'vendor_service_id' => $service->id_vendor_service,
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => '20000000.00',
            'jumlah_dp' => '5000000.00',
            'target_mulai' => now()->toDateString(),
            'target_selesai' => now()->addDays(10)->toDateString(),
        ], $admin);

        $payment = $assignment->payments()->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.projects.assignments.manage', [$project, $assignment]))
            ->assertOk()
            ->assertSee('Update Status Progres')
            ->assertSee('Simpan update progres')
            ->assertSee('Update Realisasi Pembayaran')
            ->assertSee('Simpan pembayaran');

        // 1. Submit update progres sendiri dan kembali ke halaman kelola.
        $this->actingAs($admin)
            ->post(route('admin.projects.assignments.progress.store', [$project, $assignment]), [
                'redirect_to' => 'manage',
                'judul_update' => 'Persiapan bahan acara',
                'progress_baru' => '45',
                'status_pekerjaan' => 'proses',
                'is_visible' => '1',
            ])
            ->assertRedirect(route('admin.projects.assignments.manage', [$project, $assignment]))
            ->assertSessionHas('success');

        $this->assertSame('45.00', (string) $assignment->fresh()->progress_terkini);

        // 2. Submit update realisasi pembayaran sendiri dan kembali ke halaman kelola.
        $this->actingAs($admin)
            ->patch(route('admin.projects.assignments.payments.realization', [$project, $assignment, $payment]), [
                'redirect_to' => 'manage',
                'jumlah_dibayar' => '5000000.00',
                'tanggal_bayar' => now()->toDateString(),
                'metode' => 'Transfer Bank',
                'catatan' => 'DP lunas',
            ])
            ->assertRedirect(route('admin.projects.assignments.manage', [$project, $assignment]))
            ->assertSessionHas('success');

        $payment->refresh();
        $this->assertSame('5000000.00', (string) $payment->jumlah_dibayar);
        $this->assertSame('lunas', $payment->status?->nama_status);
    }

    public function test_client_sees_manual_transfer_bank_and_whatsapp_confirmation_link_for_unpaid_terms(): void
    {
        $admin = $this->admin();
        $client = Client::factory()->create(['nama_lengkap' => 'Siti Aminah']);
        $project = Project::factory()->for($client, 'client')->create(['nama_project' => 'Resepsi Siti']);
        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'MUA Cantik',
            'telepon' => '081234567890',
            'nama_bank' => 'Bank Vendor Rahasia',
            'nomor_rekening' => '999888777666',
            'atas_nama' => 'Pemilik Vendor',
        ]);
        $service = VendorService::factory()->for($vendor, 'vendor')->create(['nama_layanan' => 'Rias Pengantin']);

        app(AssignmentService::class)->create($project, [
            'vendor_service_id' => $service->id_vendor_service,
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => '10000000.00',
            'jumlah_dp' => '3000000.00',
            'target_mulai' => now()->toDateString(),
            'target_selesai' => now()->addDays(10)->toDateString(),
        ], $admin);

        $this->actingAs($client->user)
            ->get(route('client.payments.index'))
            ->assertOk()
            ->assertSee('Manual Transfer ke Rekening WO')
            ->assertSee((string) config('gwt.wo_payment.bank_name'))
            ->assertSee((string) config('gwt.wo_payment.account_number'))
            ->assertSee((string) config('gwt.wo_payment.account_holder'))
            ->assertSee('Konfirmasi via WhatsApp')
            ->assertSee('https://wa.me/'.config('gwt.wo_payment.whatsapp').'?text=')
            ->assertDontSee('999888777666')
            ->assertDontSee('Bank Vendor Rahasia');
    }

    public function test_client_dashboard_shows_pay_button_with_wo_bank_and_whatsapp_when_payment_due(): void
    {
        $admin = $this->admin();
        $client = Client::factory()->create(['nama_lengkap' => 'Budi Santoso']);
        $project = Project::factory()->for($client, 'client')->create(['nama_project' => 'Pernikahan Budi']);
        $vendor = Vendor::factory()->create(['nama_vendor' => 'Venue Megah']);
        $service = VendorService::factory()->for($vendor, 'vendor')->create(['nama_layanan' => 'Sewa Gedung']);

        app(AssignmentService::class)->create($project, [
            'vendor_service_id' => $service->id_vendor_service,
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => '25000000.00',
            'jumlah_dp' => '5000000.00',
            'target_mulai' => now()->toDateString(),
            'target_selesai' => now()->addDays(10)->toDateString(),
        ], $admin);

        $this->actingAs($client->user)
            ->get(route('client.dashboard'))
            ->assertOk()
            ->assertSee('Bayar Sekarang')
            ->assertSee('Manual Transfer Bank (Rekening WO)')
            ->assertSee((string) config('gwt.wo_payment.bank_name'))
            ->assertSee((string) config('gwt.wo_payment.account_number'))
            ->assertSee((string) config('gwt.wo_payment.account_holder'))
            ->assertSee('Kirim Bukti via WhatsApp')
            ->assertSee('https://wa.me/'.config('gwt.wo_payment.whatsapp').'?text=');
    }

    public function test_admin_project_dashboard_and_detail_display_clear_sub_project_summary(): void
    {
        $admin = $this->admin();
        $client = Client::factory()->create(['nama_lengkap' => 'Rina & Andi']);
        $project = Project::factory()->for($client, 'client')->create(['nama_project' => 'Wedding Rina Andi']);
        $vendor = Vendor::factory()->create(['nama_vendor' => 'Foto Studio Klasik']);
        $service = VendorService::factory()->for($vendor, 'vendor')->create();

        app(AssignmentService::class)->create($project, [
            'vendor_service_id' => $service->id_vendor_service,
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => '12000000.00',
            'jumlah_dp' => '3000000.00',
            'target_mulai' => now()->toDateString(),
            'target_selesai' => now()->addDays(10)->toDateString(),
        ], $admin);

        $this->actingAs($admin)
            ->get(route('admin.projects.index'))
            ->assertOk()
            ->assertSee('Wedding Rina Andi')
            ->assertSee('Rina &amp; Andi', false)
            ->assertSee('Buka detail &amp; sub-project', false);

        $this->actingAs($admin)
            ->get(route('admin.projects.show', $project))
            ->assertOk()
            ->assertSee('Sub-Project Vendor')
            ->assertSee('Sub-Project Vendor Terlibat')
            ->assertSee('Foto Studio Klasik');
    }

    public function test_client_payments_list_orders_termins_sequentially_per_vendor(): void
    {
        $admin = $this->admin();
        $client = Client::factory()->create();
        $project = Project::factory()->for($client, 'client')->create();
        $vendor = Vendor::factory()->create(['nama_vendor' => 'Alpha Catering']);
        $service = VendorService::factory()->for($vendor, 'vendor')->create();

        $assignment = app(AssignmentService::class)->create($project, [
            'vendor_service_id' => $service->id_vendor_service,
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => '15000000.00',
            'jumlah_dp' => '0',
            'target_mulai' => now()->toDateString(),
            'target_selesai' => now()->addDays(20)->toDateString(),
        ], $admin);

        $paymentService = app(PaymentService::class);
        // Buat termin tidak berurutan (3, 1, 2) dan tanggal jatuh tempo null/acak.
        $paymentService->createTerm($assignment, [
            'termin_ke' => 3,
            'jumlah' => '5000000.00',
            'jumlah_dibayar' => '0',
            'tanggal_jatuh_tempo' => now()->addDays(1)->toDateString(),
        ], $admin);
        $paymentService->createTerm($assignment, [
            'termin_ke' => 1,
            'jumlah' => '5000000.00',
            'jumlah_dibayar' => '0',
            'tanggal_jatuh_tempo' => null,
        ], $admin);
        $paymentService->createTerm($assignment, [
            'termin_ke' => 2,
            'jumlah' => '5000000.00',
            'jumlah_dibayar' => '0',
            'tanggal_jatuh_tempo' => now()->addDays(10)->toDateString(),
        ], $admin);

        $this->actingAs($client->user)
            ->get(route('client.payments.index'))
            ->assertOk()
            ->assertSeeInOrder(['Termin 1 dari 3', 'Termin 2 dari 3', 'Termin 3 dari 3']);
    }
}
