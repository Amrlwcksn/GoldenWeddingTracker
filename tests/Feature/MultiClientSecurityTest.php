<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorService;
use App\Services\AssignmentService;
use App\Services\ClientService;
use App\Services\ClientStateBuilder;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MultiClientSecurityTest extends TestCase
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

    public function test_deactivated_client_session_is_immediately_terminated_on_next_request(): void
    {
        $client = Client::factory()->create();
        $project = Project::factory()->for($client, 'client')->create();

        $this->actingAs($client->user)
            ->get(route('client.dashboard'))
            ->assertOk();

        // Admin menonaktifkan / soft-delete client saat client masih punya sesi aktif.
        app(ClientService::class)->delete($client);
        $client->user->refresh();

        $this->actingAs($client->user)
            ->get(route('client.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();

        $this->get(route('client.projects.show', $project))
            ->assertRedirect(route('login'));
    }

    public function test_responses_include_security_headers(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_project_and_assignment_updates_invalidate_only_target_client_cache(): void
    {
        $admin = $this->admin();
        $clientA = Client::factory()->create(['nama_lengkap' => 'Client Alpha']);
        $clientB = Client::factory()->create(['nama_lengkap' => 'Client Beta']);

        $projectA = Project::factory()->for($clientA, 'client')->create(['nama_project' => 'Acara Alpha']);
        $projectB = Project::factory()->for($clientB, 'client')->create(['nama_project' => 'Acara Beta']);

        $builder = app(ClientStateBuilder::class);

        // Hangatkan cache kedua client.
        $stateA1 = $builder->forClient($clientA);
        $stateB1 = $builder->forClient($clientB);

        $this->assertSame('Acara Alpha', $stateA1['projects'][0]['nama']);
        $this->assertSame('Acara Beta', $stateB1['projects'][0]['nama']);

        // Update project A -> cache A harus ter-invalidasi segera.
        app(ProjectService::class)->update($projectA, [
            'client_id' => $clientA->id_client,
            'nama_project' => 'Acara Alpha Revisi',
            'tanggal_acara' => $projectA->tanggal_acara->toDateString(),
        ], $admin);

        $stateA2 = $builder->forClient($clientA);
        $this->assertSame('Acara Alpha Revisi', $stateA2['projects'][0]['nama']);
        $this->assertCount(0, $stateA2['projects'][0]['vendors']);

        // Tambah assignment pada project A -> cache A harus ter-invalidasi segera.
        $vendor = Vendor::factory()->create(['nama_vendor' => 'Vendor Khusus Alpha']);
        $service = VendorService::factory()->for($vendor, 'vendor')->create();

        app(AssignmentService::class)->create($projectA, [
            'vendor_service_id' => $service->id_vendor_service,
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => '10000000.00',
            'jumlah_dp' => '2000000.00',
            'target_mulai' => now()->toDateString(),
            'target_selesai' => now()->addDays(5)->toDateString(),
        ], $admin);

        $stateA3 = $builder->forClient($clientA);
        $this->assertCount(1, $stateA3['projects'][0]['vendors']);
        $this->assertSame('Vendor Khusus Alpha', $stateA3['projects'][0]['vendors'][0]['vendor']);

        // Pastikan state client B tidak tercampur data client A.
        $stateB2 = $builder->forClient($clientB);
        $this->assertCount(1, $stateB2['projects']);
        $this->assertSame('Acara Beta', $stateB2['projects'][0]['nama']);
        $this->assertCount(0, $stateB2['projects'][0]['vendors']);
    }

    public function test_heavy_and_realtime_routes_have_rate_limiting(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())->keyBy(fn ($r) => $r->getName());

        foreach (['client.state', 'client.events', 'client.reports.export', 'admin.reports.export'] as $name) {
            $route = $routes->get($name);
            $this->assertNotNull($route, "Route {$name} tidak ditemukan.");

            $hasThrottle = collect($route->gatherMiddleware())
                ->contains(fn (string $m) => str_starts_with($m, 'throttle:'));

            $this->assertTrue($hasThrottle, "Route {$name} belum memiliki rate limiter.");
        }
    }
}
