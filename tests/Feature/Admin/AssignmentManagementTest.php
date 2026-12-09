<?php

namespace Tests\Feature\Admin;

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\User;
use App\Models\VendorService;
use App\Services\AssignmentService;
use App\Support\Lookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignmentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function admin(): User
    {
        return User::where('email', config('gwt.admin.email'))->firstOrFail();
    }

    private function project(?Client $client = null): Project
    {
        return Project::factory()
            ->for($client ?? Client::factory()->create(), 'client')
            ->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function service(array $overrides = []): VendorService
    {
        return VendorService::factory()->create($overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(VendorService $service, array $overrides = []): array
    {
        return array_merge([
            'vendor_service_id' => $service->id_vendor_service,
            'status_booking' => 'pending',
            'harga_kesepakatan' => '25000000.00',
            'jumlah_dp' => '5000000.00',
            'tanggal_booking' => '2026-11-30',
            'tanggal_kesepakatan' => null,
            'target_mulai' => '2026-12-01',
            'target_selesai' => '2026-12-20',
            'catatan_client' => 'CATATAN-CLIENT-E05',
            'catatan_internal' => 'RAHASIA-INTERNAL-E05',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function assignment(Project $project, VendorService $service, array $overrides = []): ProjectVendor
    {
        return app(AssignmentService::class)->create(
            $project,
            $this->payload($service, $overrides),
            $this->admin()
        );
    }

    public function test_admin_can_open_assignment_pages_and_create_assignment(): void
    {
        $project = $this->project();
        $service = $this->service(['nama_layanan' => 'Layanan Tampil E05']);
        $inactive = $this->service([
            'nama_layanan' => 'Layanan Nonaktif E05',
            'is_active' => false,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.projects.assignments.create', $project))
            ->assertOk()
            ->assertSee('Layanan Tampil E05')
            ->assertDontSee('Layanan Nonaktif E05');

        $response = $this->post(route('admin.projects.assignments.store', $project), $this->payload($service));

        $assignment = ProjectVendor::where('vendor_service_id', $service->id_vendor_service)->firstOrFail();

        $response->assertRedirect(route('admin.projects.show', $project))
            ->assertSessionHas('success');

        $this->assertSame($project->id_project, $assignment->project_id);
        $this->assertSame($service->vendor_id, $assignment->vendor_id);
        $this->assertSame('pending', $assignment->bookingStatus->nama_status);
        $this->assertSame('25000000.00', $assignment->harga_kesepakatan);
        $this->assertSame('5000000.00', $assignment->jumlah_dp);
        $this->assertSame($this->admin()->id_user, $assignment->created_by);

        $this->get(route('admin.projects.show', $project))
            ->assertOk()
            ->assertSee('Layanan Tampil E05');

        $this->get(route('admin.projects.assignments.edit', [$project, $assignment]))
            ->assertOk()
            ->assertSee('Edit Assignment')
            ->assertSee('Layanan Tampil E05');
    }

    public function test_duplicate_service_in_same_project_is_rejected(): void
    {
        $project = $this->project();
        $service = $this->service();

        $this->actingAs($this->admin());

        $this->post(route('admin.projects.assignments.store', $project), $this->payload($service))
            ->assertRedirect();

        $this->from(route('admin.projects.assignments.create', $project))
            ->post(route('admin.projects.assignments.store', $project), $this->payload($service))
            ->assertRedirect(route('admin.projects.assignments.create', $project))
            ->assertSessionHasErrors('vendor_service_id');

        $this->assertSame(1, ProjectVendor::where('project_id', $project->id_project)->count());
    }

    public function test_same_service_can_be_assigned_to_different_projects(): void
    {
        $first = $this->project();
        $second = $this->project();
        $service = $this->service();

        $this->actingAs($this->admin());

        $this->post(route('admin.projects.assignments.store', $first), $this->payload($service))->assertRedirect();
        $this->post(route('admin.projects.assignments.store', $second), $this->payload($service))->assertRedirect();

        $this->assertSame(2, ProjectVendor::where('vendor_service_id', $service->id_vendor_service)->count());
    }

    public function test_confirmed_assignment_requires_price_and_creates_dp_term(): void
    {
        $project = $this->project();
        $service = $this->service();

        $this->actingAs($this->admin())
            ->post(route('admin.projects.assignments.store', $project), $this->payload($service, [
                'status_booking' => 'confirmed',
                'harga_kesepakatan' => null,
            ]))
            ->assertSessionHasErrors('harga_kesepakatan');

        $this->post(route('admin.projects.assignments.store', $project), $this->payload($service, [
            'status_booking' => 'confirmed',
            'jumlah_dp' => '30000000.00',
        ]))
            ->assertSessionHasErrors('jumlah_dp');

        $this->assertSame(0, ProjectVendor::count());

        $this->post(route('admin.projects.assignments.store', $project), $this->payload($service, [
            'status_booking' => 'confirmed',
        ]))->assertRedirect();

        $assignment = ProjectVendor::where('vendor_service_id', $service->id_vendor_service)->firstOrFail();

        $this->assertSame('confirmed', $assignment->bookingStatus->nama_status);
        $this->assertSame(now()->toDateString(), $assignment->tanggal_kesepakatan?->format('Y-m-d'));
        $this->assertSame('planning', $project->fresh()->status->nama_status);

        $this->assertDatabaseHas('project_vendor_payments', [
            'project_vendor_id' => $assignment->id_project_vendor,
            'termin_ke' => 1,
            'jumlah' => '5000000.00',
            'jumlah_dibayar' => '0.00',
            'status_pembayaran_id' => Lookup::statusId('payment_statuses', 'belum_bayar'),
        ]);
    }

    public function test_booking_transitions_and_cancellation_reason(): void
    {
        $project = $this->project();
        $service = $this->service(['nama_layanan' => 'Layanan Transisi E05']);
        $assignment = $this->assignment($project, $service);

        $this->actingAs($this->admin());

        $this->patch(route('admin.projects.assignments.status', [$project, $assignment]), ['status' => 'completed'])
            ->assertSessionHasErrors('status');

        $this->patch(route('admin.projects.assignments.status', [$project, $assignment]), ['status' => 'confirmed'])
            ->assertSessionHas('success');

        $this->assertSame('confirmed', $assignment->fresh()->bookingStatus->nama_status);

        $this->patch(route('admin.projects.assignments.status', [$project, $assignment]), ['status' => 'completed'])
            ->assertSessionHas('success');

        $this->assertSame('completed', $assignment->fresh()->bookingStatus->nama_status);

        $this->patch(route('admin.projects.assignments.status', [$project, $assignment]), ['status' => 'confirmed'])
            ->assertSessionHasErrors('status');

        $other = $this->assignment($project, $this->service(['nama_layanan' => 'Layanan Batal E05']));

        $this->patch(route('admin.projects.assignments.status', [$project, $other]), ['status' => 'cancelled'])
            ->assertSessionHasErrors('alasan');

        $this->patch(route('admin.projects.assignments.status', [$project, $other]), [
            'status' => 'cancelled',
            'alasan' => 'Vendor mengundurkan diri.',
        ])->assertSessionHas('success');

        $this->assertSame('cancelled', $other->fresh()->bookingStatus->nama_status);
        $this->assertStringContainsString('[BATAL] Vendor mengundurkan diri.', $other->fresh()->catatan_internal);
    }

    public function test_inactive_vendor_and_service_cannot_be_assigned(): void
    {
        $project = $this->project();
        $inactiveService = $this->service(['is_active' => false]);

        $this->actingAs($this->admin());

        $this->post(route('admin.projects.assignments.store', $project), $this->payload($inactiveService))
            ->assertSessionHasErrors('vendor_service_id');

        $service = $this->service();
        $service->vendor->update(['status_aktif' => false]);

        $this->post(route('admin.projects.assignments.store', $project), $this->payload($service->fresh()))
            ->assertSessionHasErrors('vendor_service_id');

        $this->assertSame(0, ProjectVendor::count());
    }

    public function test_client_portal_shows_assignment_without_internal_notes_and_cannot_write(): void
    {
        $project = $this->project();
        $service = $this->service(['nama_layanan' => 'Layanan Portal E05']);
        $assignment = $this->assignment($project, $service, [
            'catatan_client' => 'CATATAN-CLIENT-E05',
            'catatan_internal' => 'RAHASIA-INTERNAL-E05',
            'target_selesai' => '2026-12-20',
        ]);

        $this->actingAs($project->client->user)
            ->get(route('client.projects.show', $project))
            ->assertOk()
            ->assertSee('Layanan Portal E05')
            ->assertSee('CATATAN-CLIENT-E05')
            ->assertSee('25.000.000')
            ->assertDontSee('RAHASIA-INTERNAL-E05');

        $this->post(route('admin.projects.assignments.store', $project), $this->payload($service))
            ->assertForbidden();
        $this->patch(route('admin.projects.assignments.status', [$project, $assignment]), ['status' => 'confirmed'])
            ->assertForbidden();
        $this->delete(route('admin.projects.assignments.destroy', [$project, $assignment]))
            ->assertForbidden();
    }

    public function test_client_cannot_see_assignment_of_another_client(): void
    {
        $clientA = Client::factory()->create();
        $clientB = Client::factory()->create();
        $projectB = $this->project($clientB);
        $service = $this->service(['nama_layanan' => 'Layanan Rahasia Client B']);
        $this->assignment($projectB, $service);

        $this->actingAs($clientA->user)
            ->get(route('client.projects.show', $projectB))
            ->assertNotFound()
            ->assertDontSee('Layanan Rahasia Client B');
    }

    public function test_admin_can_soft_delete_restore_and_reject_archived_duplicate(): void
    {
        $project = $this->project();
        $service = $this->service(['nama_layanan' => 'Layanan Arsip E05']);
        $assignment = $this->assignment($project, $service);

        $this->actingAs($this->admin())
            ->delete(route('admin.projects.assignments.destroy', [$project, $assignment]))
            ->assertRedirect(route('admin.projects.show', $project));

        $this->assertSoftDeleted('project_vendors', ['id_project_vendor' => $assignment->id_project_vendor]);

        $this->get(route('admin.projects.show', $project))
            ->assertOk()
            ->assertDontSee('Layanan Arsip E05');

        $this->get(route('admin.projects.show', [$project, 'arsip' => 1]))
            ->assertOk()
            ->assertSee('Layanan Arsip E05');

        $this->post(route('admin.projects.assignments.store', $project), $this->payload($service))
            ->assertSessionHasErrors('vendor_service_id');

        $this->patch(route('admin.projects.assignments.restore', [$project, $assignment]))
            ->assertRedirect(route('admin.projects.show', [$project, 'arsip' => 1]));

        $this->assertNotSoftDeleted('project_vendors', ['id_project_vendor' => $assignment->id_project_vendor]);
        $this->assertSame(1, ProjectVendor::where('project_id', $project->id_project)->count());
    }

    public function test_admin_can_edit_assignment_values_and_notes(): void
    {
        $project = $this->project();
        $service = $this->service();
        $assignment = $this->assignment($project, $service);

        $this->actingAs($this->admin())
            ->put(route('admin.projects.assignments.update', [$project, $assignment]), $this->payload($service, [
                'harga_kesepakatan' => '31000000.00',
                'jumlah_dp' => '6000000.00',
                'target_selesai' => '2026-12-25',
                'catatan_internal' => 'CATATAN-INTERNAL-DIUBE05',
            ]))
            ->assertRedirect(route('admin.projects.show', $project));

        $assignment->refresh();

        $this->assertSame('31000000.00', $assignment->harga_kesepakatan);
        $this->assertSame('6000000.00', $assignment->jumlah_dp);
        $this->assertSame('2026-12-25', $assignment->target_selesai->format('Y-m-d'));
        $this->assertSame('CATATAN-INTERNAL-DIUBE05', $assignment->catatan_internal);
    }
}
