<?php

namespace Tests\Feature\Auth;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_admin_can_login_with_email(): void
    {
        $admin = User::where('email', config('gwt.admin.email'))->firstOrFail();

        $response = $this->post(route('login.store'), [
            'login' => $admin->email,
            'password' => config('gwt.admin.password'),
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertNotNull($admin->fresh()->last_login_at);
    }

    public function test_client_can_login_with_username(): void
    {
        $client = Client::factory()->create();

        $response = $this->post(route('login.store'), [
            'login' => $client->user->username,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('client.dashboard'));
        $this->assertAuthenticatedAs($client->user);
    }

    public function test_inactive_user_is_rejected(): void
    {
        $user = User::factory()->client()->inactive()->create();

        $response = $this->from(route('login'))->post(route('login.store'), [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_invalid_password_shows_generic_message(): void
    {
        $admin = User::where('email', config('gwt.admin.email'))->firstOrFail();

        $response = $this->from(route('login'))->post(route('login.store'), [
            'login' => $admin->email,
            'password' => 'password-salah',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'login' => 'Email/username atau password salah.',
        ]);
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failures(): void
    {
        $admin = User::where('email', config('gwt.admin.email'))->firstOrFail();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from(route('login'))->post(route('login.store'), [
                'login' => $admin->email,
                'password' => 'password-salah',
            ])->assertSessionHasErrors('login');
        }

        $response = $this->from(route('login'))->post(route('login.store'), [
            'login' => $admin->email,
            'password' => config('gwt.admin.password'),
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('login');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan login',
            session('errors')->first('login')
        );
        $this->assertGuest();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('client.dashboard'))->assertRedirect(route('login'));
        $this->get(route('home'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_logout(): void
    {
        $admin = User::where('email', config('gwt.admin.email'))->firstOrFail();

        $this->actingAs($admin)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
