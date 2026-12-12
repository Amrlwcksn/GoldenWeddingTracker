<?php

namespace Tests\Feature\Admin;

use App\Http\Requests\ResetDataRequest;
use App\Models\BookingStatus;
use App\Models\Client;
use App\Models\DocumentType;
use App\Models\PaymentStatus;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\Role;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorService;
use App\Models\WoBankAccount;
use App\Models\WorkStatus;
use App\Models\WoSetting;
use App\Services\AssignmentService;
use App\Services\DocumentService;
use App\Services\PaymentService;
use App\Services\ProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function admin(): User
    {
        return User::where('email', config('gwt.admin.email'))->firstOrFail();
    }

    public function test_admin_can_open_settings_page(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Pengaturan Sistem')
            ->assertSee('Logo Wedding Organizer')
            ->assertSee('Reset Seluruh Data')
            ->assertSee('Backup &amp; Restore Data', false)
            ->assertSee('Buka Backup &amp; Restore', false)
            ->assertSee(route('admin.backups.index'), false);
    }

    public function test_client_and_guest_cannot_access_settings_or_reset(): void
    {
        $client = Client::factory()->create();

        $this->get(route('admin.settings.index'))
            ->assertRedirect(route('login'));

        $this->delete(route('admin.settings.reset'))
            ->assertRedirect(route('login'));

        $this->actingAs($client->user)
            ->get(route('admin.settings.index'))
            ->assertForbidden();

        $this->actingAs($client->user)
            ->delete(route('admin.settings.reset'), [
                'confirmation' => ResetDataRequest::CONFIRMATION_PHRASE,
                'current_password' => 'password',
            ])
            ->assertForbidden();
    }

    public function test_reset_validates_confirmation_phrase_and_password(): void
    {
        $admin = $this->admin();
        $admin->update(['password' => Hash::make('rahasia-admin')]);

        $client = Client::factory()->create();
        Project::factory()->for($client, 'client')->create();

        $this->actingAs($admin)
            ->from(route('admin.settings.index'))
            ->delete(route('admin.settings.reset'), [
                'confirmation' => 'SALAH',
                'current_password' => 'password-salah',
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHasErrors(['confirmation', 'current_password']);

        $this->assertSame(1, Client::count());
        $this->assertSame(1, Project::count());
    }

    public function test_admin_can_reset_all_data_except_admin_accounts_and_lookups(): void
    {
        Storage::fake('local');

        $admin = $this->admin();
        $admin->update(['password' => Hash::make('rahasia-admin')]);

        $adminRoleId = Role::where('role', 'admin')->value('id_role');
        $secondAdmin = User::factory()->create([
            'role_id' => $adminRoleId,
            'username' => 'admin2',
            'email' => 'admin2@example.test',
            'password' => Hash::make('secret-2'),
        ]);

        $client = Client::factory()->create();
        $project = Project::factory()->for($client, 'client')->create();
        $vendor = Vendor::factory()->create();
        $service = VendorService::factory()->for($vendor, 'vendor')->create();
        $assignment = app(AssignmentService::class)->create($project, [
            'vendor_service_id' => $service->id_vendor_service,
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => '10000000.00',
            'jumlah_dp' => '2000000.00',
            'target_mulai' => now()->toDateString(),
            'target_selesai' => now()->addDays(10)->toDateString(),
        ], $admin);

        app(ProgressService::class)->record(
            $assignment,
            [
                'judul_update' => 'Progress awal',
                'progress_baru' => '25',
                'status_pekerjaan' => 'proses',
                'is_visible' => true,
            ],
            $admin,
            [UploadedFile::fake()->create('foto.jpg', 100, 'image/jpeg')]
        );

        $document = app(DocumentService::class)->upload(
            $assignment,
            [
                'jenis_dokumen_id' => DocumentType::where('nama_jenis', 'kontrak')->value('id_jenis_dokumen'),
                'is_visible_to_client' => true,
            ],
            $admin,
            UploadedFile::fake()->create('kontrak.pdf', 100, 'application/pdf')
        );

        app(PaymentService::class)->createTerm($assignment, [
            'termin_ke' => 2,
            'nama_termin' => 'Pelunasan',
            'jumlah' => '8000000.00',
            'jumlah_dibayar' => '0',
            'tanggal_jatuh_tempo' => now()->addDays(14)->toDateString(),
            'document_id' => $document->id_document,
        ], $admin);

        // Pastikan data soft-deleted juga ikut terhapus bersih saat reset.
        $deletedClient = Client::factory()->create();
        $deletedClient->delete();

        $expectedAdminCount = DB::table('users')->where('role_id', $adminRoleId)->count();

        $this->actingAs($admin)
            ->delete(route('admin.settings.reset'), [
                'confirmation' => ResetDataRequest::CONFIRMATION_PHRASE,
                'current_password' => 'rahasia-admin',
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success');

        $this->assertSame(0, DB::table('clients')->count());
        $this->assertSame(0, DB::table('alamat')->count());
        $this->assertSame(0, DB::table('projects')->count());
        $this->assertSame(0, DB::table('vendors')->count());
        $this->assertSame(0, DB::table('vendor_services')->count());
        $this->assertSame(0, DB::table('project_vendors')->count());
        $this->assertSame(0, DB::table('vendor_progress_updates')->count());
        $this->assertSame(0, DB::table('vendor_update_media')->count());
        $this->assertSame(0, DB::table('project_vendor_documents')->count());
        $this->assertSame(0, DB::table('project_vendor_payments')->count());

        // Hanya akun admin yang tersisa.
        $this->assertSame($expectedAdminCount, DB::table('users')->count());
        $this->assertSame(0, DB::table('users')->where('role_id', '!=', $adminRoleId)->count());
        $this->assertDatabaseHas('users', ['id_user' => $admin->id_user]);
        $this->assertDatabaseHas('users', ['id_user' => $secondAdmin->id_user]);

        // Tabel lookup tetap utuh.
        $this->assertGreaterThan(0, Role::count());
        $this->assertGreaterThan(0, ProjectStatus::count());
        $this->assertGreaterThan(0, BookingStatus::count());
        $this->assertGreaterThan(0, WorkStatus::count());
        $this->assertGreaterThan(0, PaymentStatus::count());
        $this->assertGreaterThan(0, DocumentType::count());
        $this->assertGreaterThan(0, VendorCategory::count());

        // File privat di storage lokal ikut dibersihkan.
        $this->assertSame([], Storage::disk('local')->allFiles('documents'));
        $this->assertSame([], Storage::disk('local')->allFiles('media'));

        // Rekening WO tetap dipertahankan setelah reset.
        $this->assertGreaterThan(0, WoBankAccount::count());
    }

    public function test_admin_can_manage_multiple_wo_bank_accounts_and_client_sees_active_ones(): void
    {
        $admin = $this->admin();

        // Tambah rekening kedua.
        $this->actingAs($admin)
            ->post(route('admin.settings.bank-accounts.store'), [
                'nama_bank' => 'Mandiri',
                'nomor_rekening' => '14400998877',
                'atas_nama' => 'PT Golden Wedding Mandiri',
                'nomor_whatsapp' => '628111222333',
                'urutan' => 2,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success');

        $mandiri = WoBankAccount::where('nomor_rekening', '14400998877')->firstOrFail();

        // Tambah rekening ketiga lalu nonaktifkan.
        $this->actingAs($admin)
            ->post(route('admin.settings.bank-accounts.store'), [
                'nama_bank' => 'BRI',
                'nomor_rekening' => '009988776655',
                'atas_nama' => 'PT Golden Wedding BRI',
                'urutan' => 3,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.settings.index'));

        $bri = WoBankAccount::where('nomor_rekening', '009988776655')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.settings.bank-accounts.update', $bri), [
                'nama_bank' => 'BRI',
                'nomor_rekening' => '009988776655',
                'atas_nama' => 'PT Golden Wedding BRI Updated',
                'urutan' => 3,
                // is_active tidak dikirim -> nonaktif
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success');

        $this->assertFalse($bri->fresh()->is_active);
        $this->assertSame('PT Golden Wedding BRI Updated', $bri->fresh()->atas_nama);

        // Client melihat rekening aktif (Mandiri & BCA default), tidak melihat BRI yang nonaktif.
        $client = Client::factory()->create();
        $project = Project::factory()->for($client, 'client')->create();
        $service = VendorService::factory()->create();
        app(AssignmentService::class)->create($project, [
            'vendor_service_id' => $service->id_vendor_service,
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => '10000000.00',
            'jumlah_dp' => '2000000.00',
            'target_mulai' => now()->toDateString(),
            'target_selesai' => now()->addDays(10)->toDateString(),
        ], $admin);

        $this->actingAs($client->user)
            ->get(route('client.dashboard'))
            ->assertOk()
            ->assertSee('14400998877')
            ->assertSee('Mandiri')
            ->assertDontSee('009988776655');

        // Client tidak boleh mengubah/menghapus rekening WO.
        $this->actingAs($client->user)
            ->post(route('admin.settings.bank-accounts.store'), [
                'nama_bank' => 'CIMB',
                'nomor_rekening' => '111222',
                'atas_nama' => 'Hacker',
            ])
            ->assertForbidden();

        // Admin dapat menghapus rekening.
        $this->actingAs($admin)
            ->delete(route('admin.settings.bank-accounts.destroy', $mandiri))
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('wo_bank_accounts', [
            'id_wo_bank_account' => $mandiri->id_wo_bank_account,
        ]);
    }

    public function test_admin_can_upload_and_delete_wo_logo_and_headers_display_it(): void
    {
        Storage::fake('local');

        $admin = $this->admin();
        $client = Client::factory()->create();

        // Sebelum upload, route brand.logo mengembalikan 404.
        $this->get(route('brand.logo'))->assertNotFound();

        $file = UploadedFile::fake()->create('logo-wo.png', 120, 'image/png');

        $this->actingAs($admin)
            ->post(route('admin.settings.logo.update'), ['logo' => $file])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success');

        $logoPath = WoSetting::getValue('logo_path');
        $this->assertNotNull($logoPath);
        Storage::disk('local')->assertExists($logoPath);

        // Route brand.logo dapat diakses dan header Admin & Client menampilkan img logo.
        $this->get(route('brand.logo'))->assertOk();

        $expectedSrc = route('brand.logo');
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($expectedSrc, false);

        $this->actingAs($client->user)
            ->get(route('client.dashboard'))
            ->assertOk()
            ->assertSee($expectedSrc, false);

        // Client tidak boleh mengunggah atau menghapus logo.
        $this->actingAs($client->user)
            ->post(route('admin.settings.logo.update'), [
                'logo' => UploadedFile::fake()->create('hack.png', 50, 'image/png'),
            ])
            ->assertForbidden();

        // Admin dapat menghapus logo untuk kembali ke default.
        $this->actingAs($admin)
            ->delete(route('admin.settings.logo.destroy'))
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success');

        $this->assertNull(WoSetting::getValue('logo_path'));
        Storage::disk('local')->assertMissing($logoPath);
    }
}
