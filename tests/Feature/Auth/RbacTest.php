<?php

namespace Tests\Feature\Auth;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_admin_can_open_admin_dashboard(): void
    {
        $admin = User::where('email', config('gwt.admin.email'))->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard');
    }

    public function test_client_cannot_open_admin_routes(): void
    {
        $client = Client::factory()->create();

        $this->actingAs($client->user)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_cannot_open_client_routes(): void
    {
        $admin = User::where('email', config('gwt.admin.email'))->firstOrFail();

        $this->actingAs($admin)
            ->get(route('client.dashboard'))
            ->assertForbidden();
    }

    public function test_client_can_open_client_dashboard(): void
    {
        $client = Client::factory()->create();

        $this->actingAs($client->user)
            ->get(route('client.dashboard'))
            ->assertOk()
            ->assertSee($client->nama_lengkap);
    }

    public function test_login_page_is_accessible_for_guest(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke portal');
    }
}
