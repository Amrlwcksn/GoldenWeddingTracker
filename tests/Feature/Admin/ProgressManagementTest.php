<?php

namespace Tests\Feature\Admin;

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\User;
use App\Models\VendorService;
use App\Models\VendorUpdateMedia;
use App\Services\AssignmentService;
use App\Services\ProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProgressManagementTest extends TestCase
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
            'nama_layanan' => 'Layanan Progres E06',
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
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'judul_update' => 'Update progres E06',
            'deskripsi' => 'Deskripsi update E06.',
            'progress_baru' => '25.00',
            'status_pekerjaan' => 'proses',
            'is_visible' => 1,
            'catatan_internal' => null,
        ], $overrides);
    }

    public function test_admin_can_create_progress_upload_media_and_complete_assignment(): void
    {
        $project = $this->project();
        $assignment = $this->assignment($project);

        $this->actingAs($this->admin())
            ->get(route('admin.projects.assignments.progress.create', [$project, $assignment]))
            ->assertOk()
            ->assertSee('Catat update progres');

        $response = $this->post(route('admin.projects.assignments.progress.store', [$project, $assignment]), $this->payload([
            'judul_update' => 'Update media selesai',
            'progress_baru' => '100',
            'status_pekerjaan' => 'selesai',
            'media' => [UploadedFile::fake()->create('foto-progres.jpg', 10, 'image/jpeg')],
        ]));

        $response->assertRedirect(route('admin.projects.assignments.progress.index', [$project, $assignment]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('vendor_progress_updates', [
            'project_vendor_id' => $assignment->id_project_vendor,
            'judul_update' => 'Update media selesai',
            'progress_lama' => '0.00',
            'progress_baru' => '100.00',
            'is_visible' => 1,
            'created_by' => $this->admin()->id_user,
        ]);

        $this->assertSame('100.00', $assignment->fresh()->progress_terkini);
        $this->assertSame('completed', $assignment->fresh()->bookingStatus->nama_status);
        $this->assertSame('selesai', $project->fresh()->status->nama_status);

        $media = VendorUpdateMedia::firstOrFail();
        $this->assertStringStartsWith('media/', $media->path_file);
        $this->assertStringEndsWith('.jpg', $media->path_file);
        $this->assertStringNotContainsString('foto-progres.jpg', $media->path_file);
        Storage::disk('local')->assertExists($media->path_file);

        $this->get(route('admin.projects.assignments.progress.index', [$project, $assignment]))
            ->assertOk()
            ->assertSee('Update media selesai')
            ->assertSee('foto-progres.jpg');

        $this->get(route('admin.projects.assignments.progress.media.download', [$project, $assignment, $media->progressUpdate, $media]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_progress_validation_rejects_out_of_range_and_unexplained_decrease(): void
    {
        $project = $this->project();
        $assignment = $this->assignment($project);

        $this->actingAs($this->admin());

        $this->post(route('admin.projects.assignments.progress.store', [$project, $assignment]), $this->payload([
            'progress_baru' => '150',
        ]))->assertSessionHasErrors('progress_baru');

        $this->assertSame(0, $assignment->progressUpdates()->count());

        $this->post(route('admin.projects.assignments.progress.store', [$project, $assignment]), $this->payload([
            'judul_update' => 'Progres naik',
            'progress_baru' => '60',
        ]))->assertSessionHas('success');

        $this->post(route('admin.projects.assignments.progress.store', [$project, $assignment]), $this->payload([
            'judul_update' => 'Progres turun tanpa alasan',
            'progress_baru' => '40',
            'status_pekerjaan' => 'proses',
        ]))->assertSessionHasErrors('catatan_internal');

        $this->assertSame(1, $assignment->progressUpdates()->count());

        $this->post(route('admin.projects.assignments.progress.store', [$project, $assignment]), $this->payload([
            'judul_update' => 'Progres turun dengan revisi',
            'progress_baru' => '40',
            'status_pekerjaan' => 'revisi',
            'catatan_internal' => 'Bagian harus dikerjakan ulang.',
        ]))->assertSessionHas('success');

        $latest = $assignment->progressUpdates()->latest('id_update')->firstOrFail();
        $this->assertSame('60.00', $latest->progress_lama);
        $this->assertSame('40.00', $latest->progress_baru);
        $this->assertSame('40.00', $assignment->fresh()->progress_terkini);
    }

    public function test_hidden_update_requires_internal_reason(): void
    {
        $project = $this->project();
        $assignment = $this->assignment($project);

        $this->actingAs($this->admin());

        $this->post(route('admin.projects.assignments.progress.store', [$project, $assignment]), $this->payload([
            'is_visible' => 0,
            'catatan_internal' => null,
        ]))->assertSessionHasErrors('catatan_internal');

        $this->post(route('admin.projects.assignments.progress.store', [$project, $assignment]), $this->payload([
            'judul_update' => 'Update internal saja',
            'is_visible' => 0,
            'catatan_internal' => 'Menunggu konfirmasi harga.',
        ]))->assertSessionHas('success');

        $this->assertDatabaseHas('vendor_progress_updates', [
            'judul_update' => 'Update internal saja',
            'is_visible' => 0,
            'catatan_internal' => 'Menunggu konfirmasi harga.',
        ]);
    }

    public function test_admin_can_edit_update_and_soft_delete_recalculates_progress(): void
    {
        $project = $this->project();
        $assignment = $this->assignment($project);
        $service = app(ProgressService::class);

        $service->record($assignment, $this->payload([
            'judul_update' => 'Update pertama',
            'progress_baru' => '30',
        ]), $this->admin());

        $second = $service->record($assignment, $this->payload([
            'judul_update' => 'Update kedua',
            'progress_baru' => '60',
            'media' => [UploadedFile::fake()->create('arsip.jpg', 10, 'image/jpeg')],
        ]), $this->admin());

        $this->assertDatabaseHas('vendor_update_media', [
            'update_id' => $second->id_update,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.projects.assignments.progress.edit', [$project, $assignment, $second]))
            ->assertOk()
            ->assertSee('Edit update progres');

        $this->put(route('admin.projects.assignments.progress.update', [$project, $assignment, $second]), $this->payload([
            'judul_update' => 'Update kedua direvisi',
            'progress_baru' => '70',
        ]))->assertRedirect(route('admin.projects.assignments.progress.index', [$project, $assignment]));

        $this->assertSame('70.00', $second->fresh()->progress_baru);
        $this->assertSame($this->admin()->id_user, $second->fresh()->updated_by);
        $this->assertSame('70.00', $assignment->fresh()->progress_terkini);

        $this->delete(route('admin.projects.assignments.progress.destroy', [$project, $assignment, $second]))
            ->assertRedirect(route('admin.projects.assignments.progress.index', [$project, $assignment]));

        $this->assertSoftDeleted('vendor_progress_updates', ['id_update' => $second->id_update]);
        $this->assertSoftDeleted('vendor_update_media', ['update_id' => $second->id_update]);
        $this->assertSame('30.00', $assignment->fresh()->progress_terkini);
    }

    public function test_timeline_can_be_filtered_by_work_status_and_date(): void
    {
        $project = $this->project();
        $assignment = $this->assignment($project);
        $service = app(ProgressService::class);

        $service->record($assignment, $this->payload([
            'judul_update' => 'Update proses unik',
            'progress_baru' => '10',
            'status_pekerjaan' => 'proses',
        ]), $this->admin());

        $service->record($assignment, $this->payload([
            'judul_update' => 'Update revisi unik',
            'progress_baru' => '20',
            'status_pekerjaan' => 'revisi',
            'catatan_internal' => 'Perbaikan kecil.',
        ]), $this->admin());

        $this->actingAs($this->admin())
            ->get(route('admin.projects.assignments.progress.index', [$project, $assignment, 'status_pekerjaan' => 'revisi']))
            ->assertOk()
            ->assertSee('Update revisi unik')
            ->assertDontSee('Update proses unik');

        $this->get(route('admin.projects.assignments.progress.index', [
            $project,
            $assignment,
            'dari' => now()->addDay()->toDateString(),
        ]))->assertOk()->assertDontSee('Update revisi unik');

        $this->get(route('admin.projects.assignments.progress.index', [
            $project,
            $assignment,
            'sampai' => '2026-13-01',
        ]))->assertSessionHasErrors('sampai');
    }

    public function test_overdue_assignments_are_listed_and_cleared_when_completed(): void
    {
        $project = $this->project();
        $assignment = $this->assignment($project, [
            'target_selesai' => now()->subDay()->toDateString(),
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Vendor terlambat')
            ->assertSee('Layanan Progres E06');

        $this->get(route('admin.projects.show', $project))
            ->assertOk()
            ->assertSee('Terlambat');

        app(ProgressService::class)->record($assignment, $this->payload([
            'progress_baru' => '100',
            'status_pekerjaan' => 'selesai',
        ]), $this->admin());

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Layanan Progres E06');
    }
}
