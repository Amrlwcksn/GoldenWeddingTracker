<?php

namespace Tests\Feature\Admin;

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorService;
use App\Services\VendorCatalogService;
use App\Support\Lookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class VendorManagementTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function admin(): User
    {
        return User::where('email', config('gwt.admin.email'))->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function vendorPayload(array $overrides = []): array
    {
        return array_merge([
            'nama_vendor' => 'Vendor Uji E04',
            'nama_kontak' => 'Budi Santoso',
            'email' => 'vendor@example.com',
            'telepon' => '081234567890',
            'alamat' => 'Jl. Melati No. 10, Bandung',
            'deskripsi' => 'Vendor untuk pengujian E04.',
            'nama_bank' => 'BCA',
            'nomor_rekening' => '1234567890',
            'atas_nama' => 'Budi Santoso',
            'npwp' => '12.345.678.9-012.345',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function servicePayload(VendorCategory $category, array $overrides = []): array
    {
        return array_merge([
            'kategori_vendor_id' => $category->id_kategori_vendor,
            'nama_layanan' => 'Paket Uji E04',
            'deskripsi_layanan' => 'Layanan untuk pengujian.',
            'harga_dasar' => '25000000.00',
            'satuan' => 'per paket',
        ], $overrides);
    }

    public function test_admin_can_open_vendor_pages(): void
    {
        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'Vendor Tampil',
            'nomor_rekening' => '1234567890',
        ]);
        VendorService::factory()->for($vendor)->create();

        $this->actingAs($this->admin())
            ->get(route('admin.vendors.index'))
            ->assertOk()
            ->assertSee('Vendor Tampil')
            ->assertSee('Tambah Vendor');

        $this->get(route('admin.vendors.create'))->assertOk()->assertSee('Data pembayaran');

        $this->get(route('admin.vendors.show', $vendor))
            ->assertOk()
            ->assertSee('Vendor Tampil')
            ->assertSee('1234567890', false)
            ->assertDontSee('Vendor Uji E04');

        $this->get(route('admin.vendors.edit', $vendor))->assertOk()->assertSee('Simpan perubahan');

        $this->get(route('admin.vendors.catalog'))->assertOk()->assertSee('Katalog Vendor');

        $this->get(route('admin.vendor-categories.index'))->assertOk()->assertSee('Kategori Vendor');
        $this->get(route('admin.vendor-categories.create'))->assertOk()->assertSee('Simpan kategori');
    }

    public function test_admin_can_create_vendor_with_bank_data(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.vendors.store'), $this->vendorPayload())
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('vendors', [
            'nama_vendor' => 'Vendor Uji E04',
            'nama_bank' => 'BCA',
            'nomor_rekening' => '1234567890',
            'atas_nama' => 'Budi Santoso',
            'npwp' => '12.345.678.9-012.345',
            'status_aktif' => 1,
        ]);
    }

    public function test_vendor_creation_validates_required_and_contact_fields(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.vendors.store'), $this->vendorPayload([
                'nama_vendor' => '',
                'email' => 'bukan-email',
            ]))
            ->assertSessionHasErrors(['nama_vendor', 'email']);

        $this->assertSame(0, Vendor::count());
    }

    public function test_admin_can_update_vendor_and_toggle_active_status(): void
    {
        $vendor = Vendor::factory()->create();

        $this->actingAs($this->admin())
            ->put(route('admin.vendors.update', $vendor), $this->vendorPayload([
                'nama_vendor' => 'Vendor Diubah',
                'nama_bank' => 'Mandiri',
            ]))
            ->assertRedirect(route('admin.vendors.show', $vendor));

        $vendor->refresh();
        $this->assertSame('Vendor Diubah', $vendor->nama_vendor);
        $this->assertSame('Mandiri', $vendor->nama_bank);

        $this->patch(route('admin.vendors.status', $vendor), ['aktif' => 0])
            ->assertSessionHas('success');

        $this->assertFalse($vendor->fresh()->status_aktif);
    }

    public function test_admin_can_soft_delete_and_restore_vendor(): void
    {
        $vendor = Vendor::factory()->create(['nama_vendor' => 'Vendor Arsip']);

        $this->actingAs($this->admin())
            ->delete(route('admin.vendors.destroy', $vendor))
            ->assertRedirect(route('admin.vendors.index'));

        $this->assertSoftDeleted('vendors', ['id_vendor' => $vendor->id_vendor]);

        $this->get(route('admin.vendors.index'))->assertOk()->assertDontSee('Vendor Arsip');
        $this->get(route('admin.vendors.index', ['status' => 'deleted']))->assertOk()->assertSee('Vendor Arsip');

        $this->patch(route('admin.vendors.restore', $vendor))
            ->assertRedirect(route('admin.vendors.index', ['status' => 'deleted']));

        $this->assertNotSoftDeleted('vendors', ['id_vendor' => $vendor->id_vendor]);
    }

    public function test_vendor_used_by_assignment_cannot_be_deleted(): void
    {
        $assignment = $this->assignment();
        $vendor = $assignment->vendor;

        $this->actingAs($this->admin())
            ->delete(route('admin.vendors.destroy', $vendor))
            ->assertSessionHasErrors('vendor');

        $this->assertNotSoftDeleted('vendors', ['id_vendor' => $vendor->id_vendor]);
    }

    public function test_admin_can_manage_vendor_categories(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.vendor-categories.store'), [
                'nama_kategori' => 'katering',
                'deskripsi' => 'Kategori uji',
            ])
            ->assertRedirect(route('admin.vendor-categories.index'));

        $category = VendorCategory::where('nama_kategori', 'katering')->firstOrFail();

        $this->post(route('admin.vendor-categories.store'), ['nama_kategori' => 'katering'])
            ->assertSessionHasErrors('nama_kategori');

        $this->put(route('admin.vendor-categories.update', $category), [
            'nama_kategori' => 'katering-edit',
            'deskripsi' => 'Kategori diubah',
        ])->assertRedirect(route('admin.vendor-categories.index'));

        $this->assertSame('katering-edit', $category->fresh()->nama_kategori);
    }

    public function test_category_used_by_service_cannot_be_deleted(): void
    {
        $service = VendorService::factory()->create();

        $this->actingAs($this->admin())
            ->delete(route('admin.vendor-categories.destroy', $service->category))
            ->assertSessionHasErrors('kategori');

        $this->assertDatabaseHas('vendor_categories', ['id_kategori_vendor' => $service->kategori_vendor_id]);
    }

    public function test_admin_can_manage_services_with_price_and_unit(): void
    {
        $vendor = Vendor::factory()->create();
        $category = VendorCategory::firstOrFail();

        $this->actingAs($this->admin())
            ->post(route('admin.vendors.services.store', $vendor), $this->servicePayload($category))
            ->assertRedirect(route('admin.vendors.services.index', $vendor));

        $service = VendorService::where('nama_layanan', 'Paket Uji E04')->firstOrFail();

        $this->assertSame('25000000.00', $service->harga_dasar);
        $this->assertSame('per paket', $service->satuan);
        $this->assertSame($vendor->id_vendor, $service->vendor_id);
        $this->assertSame($category->id_kategori_vendor, $service->kategori_vendor_id);

        $this->post(route('admin.vendors.services.store', $vendor), $this->servicePayload($category))
            ->assertSessionHasErrors('nama_layanan');

        $this->put(route('admin.vendors.services.update', [$vendor, $service]), $this->servicePayload($category, [
            'nama_layanan' => 'Paket Uji Diubah',
            'harga_dasar' => '30000000.00',
        ]))->assertRedirect(route('admin.vendors.services.index', $vendor));

        $this->assertSame('30000000.00', $service->fresh()->harga_dasar);
    }

    public function test_service_can_be_deleted_softly_restored_and_recreated(): void
    {
        $vendor = Vendor::factory()->create();
        $category = VendorCategory::firstOrFail();

        $this->actingAs($this->admin());

        $this->post(route('admin.vendors.services.store', $vendor), $this->servicePayload($category))
            ->assertRedirect();

        $service = VendorService::where('nama_layanan', 'Paket Uji E04')->firstOrFail();

        $this->delete(route('admin.vendors.services.destroy', [$vendor, $service]))->assertRedirect();
        $this->assertSoftDeleted('vendor_services', ['id_vendor_service' => $service->id_vendor_service]);

        $this->patch(route('admin.vendors.services.restore', [$vendor, $service]))->assertRedirect();
        $this->assertNotSoftDeleted('vendor_services', ['id_vendor_service' => $service->id_vendor_service]);

        $this->delete(route('admin.vendors.services.destroy', [$vendor, $service]))->assertRedirect();

        $this->post(route('admin.vendors.services.store', $vendor), $this->servicePayload($category, [
            'harga_dasar' => '40000000.00',
        ]))->assertRedirect();

        $this->assertSame(1, VendorService::withTrashed()->where('nama_layanan', 'Paket Uji E04')->count());
        $this->assertSame('40000000.00', VendorService::where('nama_layanan', 'Paket Uji E04')->firstOrFail()->harga_dasar);
    }

    public function test_service_used_by_assignment_cannot_be_deleted(): void
    {
        $assignment = $this->assignment();

        $this->actingAs($this->admin())
            ->delete(route('admin.vendors.services.destroy', [$assignment->vendor, $assignment->vendorService]))
            ->assertSessionHasErrors('layanan');

        $this->assertNotSoftDeleted('vendor_services', ['id_vendor_service' => $assignment->vendor_service_id]);
    }

    public function test_assignable_services_exclude_inactive_vendor_and_service(): void
    {
        $activeVendor = Vendor::factory()->create();
        $inactiveVendor = Vendor::factory()->inactive()->create();
        $category = VendorCategory::firstOrFail();

        $available = VendorService::factory()->for($activeVendor)->for($category, 'category')->create(['nama_layanan' => 'Layanan Tersedia']);
        $inactiveService = VendorService::factory()->for($activeVendor)->for($category, 'category')->inactive()->create(['nama_layanan' => 'Layanan Nonaktif']);
        $vendorInactive = VendorService::factory()->for($inactiveVendor)->for($category, 'category')->create(['nama_layanan' => 'Layanan Vendor Nonaktif']);

        $ids = app(VendorCatalogService::class)->assignableServices()->pluck('id_vendor_service')->all();

        $this->assertContains($available->id_vendor_service, $ids);
        $this->assertNotContains($inactiveService->id_vendor_service, $ids);
        $this->assertNotContains($vendorInactive->id_vendor_service, $ids);
        $this->assertCount(1, app(VendorCatalogService::class)->assignableServices($activeVendor->id_vendor)->get());
    }

    public function test_assert_assignable_rejects_inactive_vendor_and_service(): void
    {
        $service = VendorService::factory()->create();
        $catalog = app(VendorCatalogService::class);

        $catalog->assertAssignable($service);

        $service->update(['is_active' => false]);
        try {
            $catalog->assertAssignable($service);
            $this->fail('Layanan nonaktif seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('vendor_service_id', $exception->errors());
        }

        $service->update(['is_active' => true]);
        $service->vendor->update(['status_aktif' => false]);

        try {
            $catalog->assertAssignable($service->fresh());
            $this->fail('Vendor nonaktif seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('vendor_service_id', $exception->errors());
        }
    }

    public function test_catalog_only_shows_active_vendors_and_hides_bank_data(): void
    {
        Vendor::factory()->create([
            'nama_vendor' => 'Vendor Katalog Aktif',
            'nomor_rekening' => '9999999999',
        ]);
        Vendor::factory()->inactive()->create(['nama_vendor' => 'Vendor Katalog Nonaktif']);

        $this->actingAs($this->admin())
            ->get(route('admin.vendors.catalog'))
            ->assertOk()
            ->assertSee('Vendor Katalog Aktif')
            ->assertDontSee('Vendor Katalog Nonaktif')
            ->assertDontSee('9999999999');
    }

    public function test_client_cannot_access_vendor_management(): void
    {
        $client = Client::factory()->withAlamat()->create();
        $vendor = Vendor::factory()->create();

        $this->actingAs($client->user);

        $this->get(route('admin.vendors.index'))->assertForbidden();
        $this->get(route('admin.vendors.show', $vendor))->assertForbidden();
        $this->get(route('admin.vendor-categories.index'))->assertForbidden();
        $this->post(route('admin.vendors.store'), $this->vendorPayload())->assertForbidden();
        $this->delete(route('admin.vendors.destroy', $vendor))->assertForbidden();
    }

    public function test_vendor_has_no_login_or_account_route(): void
    {
        $this->assertFalse(Route::has('vendor.login'));
        $this->assertFalse(Route::has('vendor.register'));
        $this->assertFalse(Route::has('vendor.dashboard'));

        foreach (Route::getRoutes() as $route) {
            $this->assertStringNotContainsString('vendor/login', (string) $route->uri());
            $this->assertStringNotContainsString('vendor/register', (string) $route->uri());
        }

        $this->assertSame(1, User::where('email', config('gwt.admin.email'))->count());
    }

    private function assignment(): ProjectVendor
    {
        $client = Client::factory()->withAlamat()->create();
        $project = Project::factory()->for($client, 'client')->create();
        $service = VendorService::factory()->create();

        return ProjectVendor::create([
            'project_id' => $project->id_project,
            'vendor_id' => $service->vendor_id,
            'vendor_service_id' => $service->id_vendor_service,
            'status_booking_id' => Lookup::statusId('booking_statuses', 'pending'),
            'harga_kesepakatan' => '10000000.00',
            'created_by' => $this->admin()->id_user,
        ]);
    }
}
