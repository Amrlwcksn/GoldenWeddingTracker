<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_client_cannot_view_another_client_project(): void
    {
        $clientA = Client::factory()->create();
        $clientB = Client::factory()->create();
        $projectB = Project::factory()->for($clientB, 'client')->create();

        $this->actingAs($clientA->user)
            ->get(route('client.projects.show', $projectB))
            ->assertNotFound();
    }

    public function test_client_dashboard_only_lists_own_projects(): void
    {
        $clientA = Client::factory()->create();
        $clientB = Client::factory()->create();

        $projectA = Project::factory()->for($clientA, 'client')->create([
            'nama_project' => 'Pernikahan Milik Client A',
        ]);
        $projectB = Project::factory()->for($clientB, 'client')->create([
            'nama_project' => 'Pernikahan Milik Client B',
        ]);

        $this->actingAs($clientA->user)
            ->get(route('client.dashboard'))
            ->assertOk()
            ->assertSee($projectA->nama_project)
            ->assertDontSee($projectB->nama_project);
    }

    public function test_client_cannot_see_internal_notes(): void
    {
        $client = Client::factory()->create();
        $project = Project::factory()->for($client, 'client')->create([
            'catatan_internal' => 'RAHASIA-INTERNAL-WO',
            'catatan_client' => 'Catatan untuk client',
        ]);

        $this->actingAs($client->user)
            ->get(route('client.projects.show', $project))
            ->assertOk()
            ->assertSee('Catatan untuk client')
            ->assertDontSee('RAHASIA-INTERNAL-WO');
    }

    public function test_client_can_view_own_project(): void
    {
        $client = Client::factory()->create();
        $project = Project::factory()->for($client, 'client')->create();

        $this->actingAs($client->user)
            ->get(route('client.projects.show', $project))
            ->assertOk()
            ->assertSee($project->nama_project);
    }
}
