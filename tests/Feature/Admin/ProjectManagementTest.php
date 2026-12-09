<?php

namespace Tests\Feature\Admin;

use App\Enums\ProjectStatusName;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectService;
use App\Support\Lookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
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
    private function payload(Client $client, array $overrides = []): array
    {
        return array_merge([
            'client_id' => $client->id_client,
            'nama_project' => 'Project Uji E03',
            'jenis_acara' => 'Pernikahan',
            'tanggal_acara' => '2026-12-20',
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '15:00',
            'lokasi_acara' => 'Gedung Serbaguna Bandung',
            'jumlah_tamu' => 250,
            'budget' => '150000000.00',
            'catatan_internal' => 'RAHASIA-INTERNAL-E03',
            'catatan_client' => 'Catatan untuk client E03',
        ], $overrides);
    }

    public function test_admin_can_open_project_pages(): void
    {
        $client = Client::factory()->withAlamat()->create();
        $project = Project::factory()->for($client, 'client')->create([
            'nama_project' => 'Project Tampil',
            'catatan_internal' => 'CATATAN-INTERNAL-ADMIN',
            'catatan_client' => 'CATATAN-CLIENT',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.projects.index'))
            ->assertOk()
            ->assertSee('Project Tampil')
            ->assertSee('Tambah Project');

        $this->get(route('admin.projects.create'))->assertOk()->assertSee('Data project');

        $this->get(route('admin.projects.show', $project))
            ->assertOk()
            ->assertSee('Project Tampil')
            ->assertSee('CATATAN-INTERNAL-ADMIN')
            ->assertSee('CATATAN-CLIENT');

        $this->get(route('admin.projects.edit', $project))
            ->assertOk()
            ->assertSee('Simpan perubahan');
    }

    public function test_admin_can_create_project_with_generated_code_and_draft_status(): void
    {
        $client = Client::factory()->withAlamat()->create();
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->post(route('admin.projects.store'), $this->payload($client));

        $project = Project::where('nama_project', 'Project Uji E03')->firstOrFail();

        $response->assertRedirect(route('admin.projects.show', $project))
            ->assertSessionHas('success');

        $this->assertSame('WD-'.now()->year.'-001', $project->kode_project);
        $this->assertSame(ProjectStatusName::Draft->value, $project->status->nama_status);
        $this->assertSame($admin->id_user, $project->created_by);
        $this->assertSame($admin->id_user, $project->updated_by);
        $this->assertSame($client->id_client, $project->client_id);

        $this->assertDatabaseHas('projects', [
            'id_project' => $project->id_project,
            'kode_project' => 'WD-'.now()->year.'-001',
            'status_id' => Lookup::statusId('project_statuses', ProjectStatusName::Draft->value),
            'budget' => '150000000.00',
        ]);
    }

    public function test_project_codes_are_unique_and_sequential(): void
    {
        $first = Client::factory()->withAlamat()->create();
        $second = Client::factory()->withAlamat()->create();

        $this->actingAs($this->admin());

        $this->post(route('admin.projects.store'), $this->payload($first, [
            'nama_project' => 'Project Pertama',
        ]))->assertRedirect();

        $this->post(route('admin.projects.store'), $this->payload($second, [
            'nama_project' => 'Project Kedua',
        ]))->assertRedirect();

        $this->assertSame('WD-'.now()->year.'-001', Project::where('nama_project', 'Project Pertama')->firstOrFail()->kode_project);
        $this->assertSame('WD-'.now()->year.'-002', Project::where('nama_project', 'Project Kedua')->firstOrFail()->kode_project);
    }

    public function test_project_creation_retries_when_generated_code_collides(): void
    {
        $client = Client::factory()->withAlamat()->create();
        $other = Client::factory()->withAlamat()->create();

        Project::factory()->for($other, 'client')->create([
            'kode_project' => 'WD-'.now()->year.'-001',
        ]);

        $service = new class extends ProjectService
        {
            public int $calls = 0;

            protected function generateKodeProject(): string
            {
                $this->calls++;

                return $this->calls === 1
                    ? 'WD-'.now()->year.'-001'
                    : 'WD-'.now()->year.'-002';
            }
        };

        $project = $service->create($this->payload($client), $this->admin());

        $this->assertSame(2, $service->calls);
        $this->assertSame('WD-'.now()->year.'-002', $project->kode_project);
    }

    public function test_client_with_active_project_cannot_get_another_project(): void
    {
        $client = Client::factory()->withAlamat()->create();
        Project::factory()->for($client, 'client')->create();

        $this->actingAs($this->admin())
            ->post(route('admin.projects.store'), $this->payload($client))
            ->assertSessionHasErrors('client_id');

        $this->assertSame(1, Project::where('client_id', $client->id_client)->count());

        Project::where('client_id', $client->id_client)->firstOrFail()->update([
            'status_id' => Lookup::statusId('project_statuses', ProjectStatusName::Selesai->value),
        ]);

        $this->post(route('admin.projects.store'), $this->payload($client, [
            'nama_project' => 'Project Setelah Selesai',
        ]))->assertSessionHas('success');

        $this->assertSame(2, Project::where('client_id', $client->id_client)->count());
    }

    public function test_status_transition_flow_is_enforced(): void
    {
        $client = Client::factory()->withAlamat()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.projects.store'), $this->payload($client))
            ->assertRedirect();

        $project = Project::where('nama_project', 'Project Uji E03')->firstOrFail();

        foreach (['planning', 'berjalan', 'selesai'] as $status) {
            $this->patch(route('admin.projects.status', $project), ['status' => $status])
                ->assertSessionHas('success');

            $this->assertSame($status, $project->fresh()->status->nama_status);
        }
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $client = Client::factory()->withAlamat()->create();
        $project = Project::factory()->for($client, 'client')->create();

        $this->actingAs($this->admin())
            ->patch(route('admin.projects.status', $project), ['status' => ProjectStatusName::Selesai->value])
            ->assertSessionHasErrors('status');

        $this->assertSame(ProjectStatusName::Draft->value, $project->fresh()->status->nama_status);
    }

    public function test_cancellation_requires_reason_and_is_stored_in_internal_notes(): void
    {
        $client = Client::factory()->withAlamat()->create();
        $project = Project::factory()->for($client, 'client')->create([
            'catatan_internal' => 'Catatan lama',
        ]);

        $this->actingAs($this->admin())
            ->patch(route('admin.projects.status', $project), ['status' => ProjectStatusName::Dibatalkan->value])
            ->assertSessionHasErrors('alasan');

        $this->patch(route('admin.projects.status', $project), [
            'status' => ProjectStatusName::Dibatalkan->value,
            'alasan' => 'Client menunda acara',
        ])->assertSessionHas('success');

        $project->refresh();

        $this->assertSame(ProjectStatusName::Dibatalkan->value, $project->status->nama_status);
        $this->assertStringContainsString('Catatan lama', (string) $project->catatan_internal);
        $this->assertStringContainsString('[BATAL] Client menunda acara', (string) $project->catatan_internal);

        $this->get(route('admin.projects.show', $project))
            ->assertOk()
            ->assertSee('Tidak ada transisi lanjutan');
    }

    public function test_admin_can_update_project_without_changing_code_or_status(): void
    {
        $client = Client::factory()->withAlamat()->create();
        $project = Project::factory()->for($client, 'client')->create([
            'status_id' => Lookup::statusId('project_statuses', ProjectStatusName::Planning->value),
        ]);
        $originalCode = $project->kode_project;

        $this->actingAs($this->admin())
            ->put(route('admin.projects.update', $project), $this->payload($client, [
                'nama_project' => 'Project Diubah',
                'budget' => '200000000.00',
            ]))
            ->assertRedirect(route('admin.projects.show', $project))
            ->assertSessionHas('success');

        $project->refresh();

        $this->assertSame($originalCode, $project->kode_project);
        $this->assertSame(ProjectStatusName::Planning->value, $project->status->nama_status);
        $this->assertSame('Project Diubah', $project->nama_project);
        $this->assertSame('200000000.00', $project->budget);
    }

    public function test_admin_can_soft_delete_and_restore_project(): void
    {
        $client = Client::factory()->withAlamat()->create();
        $project = Project::factory()->for($client, 'client')->create([
            'nama_project' => 'Project Arsip',
        ]);

        $this->actingAs($this->admin())
            ->delete(route('admin.projects.destroy', $project))
            ->assertRedirect(route('admin.projects.index'));

        $this->assertSoftDeleted('projects', ['id_project' => $project->id_project]);

        $this->get(route('admin.projects.index'))->assertOk()->assertDontSee('Project Arsip');
        $this->get(route('admin.projects.index', ['arsip' => 1]))->assertOk()->assertSee('Project Arsip');

        $this->patch(route('admin.projects.restore', $project))
            ->assertRedirect(route('admin.projects.index', ['arsip' => 1]));

        $this->assertNotSoftDeleted('projects', ['id_project' => $project->id_project]);
    }

    public function test_admin_can_filter_projects_by_status_and_date(): void
    {
        $clientA = Client::factory()->withAlamat()->create();
        $clientB = Client::factory()->withAlamat()->create();

        Project::factory()->for($clientA, 'client')->create([
            'nama_project' => 'Project Filter A',
            'tanggal_acara' => '2026-12-01',
            'status_id' => Lookup::statusId('project_statuses', ProjectStatusName::Planning->value),
        ]);
        Project::factory()->for($clientB, 'client')->create([
            'nama_project' => 'Project Filter B',
            'tanggal_acara' => '2027-02-10',
        ]);

        $this->actingAs($this->admin());

        $this->get(route('admin.projects.index', ['status' => ProjectStatusName::Planning->value]))
            ->assertOk()
            ->assertSee('Project Filter A')
            ->assertDontSee('Project Filter B');

        $this->get(route('admin.projects.index', ['dari' => '2026-11-20', 'sampai' => '2026-12-10']))
            ->assertOk()
            ->assertSee('Project Filter A')
            ->assertDontSee('Project Filter B');
    }

    public function test_client_cannot_manage_projects(): void
    {
        $client = Client::factory()->withAlamat()->create();
        $project = Project::factory()->for($client, 'client')->create();

        $this->actingAs($client->user);

        $this->get(route('admin.projects.index'))->assertForbidden();
        $this->get(route('admin.projects.create'))->assertForbidden();
        $this->get(route('admin.projects.show', $project))->assertForbidden();
        $this->post(route('admin.projects.store'), $this->payload($client))->assertForbidden();
        $this->patch(route('admin.projects.status', $project), ['status' => 'planning'])->assertForbidden();
        $this->delete(route('admin.projects.destroy', $project))->assertForbidden();
    }

    public function test_client_never_receives_internal_notes(): void
    {
        $client = Client::factory()->withAlamat()->create();
        $project = Project::factory()->for($client, 'client')->create([
            'catatan_internal' => 'RAHASIA-ADMIN-E03',
            'catatan_client' => 'Catatan aman untuk client',
        ]);

        $this->actingAs($client->user)
            ->get(route('client.projects.show', $project))
            ->assertOk()
            ->assertSee('Catatan aman untuk client')
            ->assertDontSee('RAHASIA-ADMIN-E03');

        $this->get(route('client.dashboard'))
            ->assertOk()
            ->assertDontSee('RAHASIA-ADMIN-E03');
    }
}
