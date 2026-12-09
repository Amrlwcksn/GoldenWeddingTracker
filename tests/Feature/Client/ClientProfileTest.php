<?php

namespace Tests\Feature\Client;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClientProfileTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_client_can_view_own_profile_and_address(): void
    {
        $client = Client::factory()->withAlamat()->create([
            'nama_lengkap' => 'Profil Saya Sendiri',
        ]);

        $this->actingAs($client->user)
            ->get(route('client.profile.show'))
            ->assertOk()
            ->assertSee('Profil Saya Sendiri')
            ->assertSee($client->alamat->provinsi)
            ->assertSee($client->alamat->kabupaten)
            ->assertSee($client->user->email);
    }

    public function test_client_cannot_view_another_client_data(): void
    {
        $clientA = Client::factory()->withAlamat()->create([
            'nama_lengkap' => 'Client AProf',
        ]);
        $clientB = Client::factory()->withAlamat()->create([
            'nama_lengkap' => 'Client BProf',
        ]);

        $this->actingAs($clientA->user)
            ->get(route('client.profile.show'))
            ->assertOk()
            ->assertSee('Client AProf')
            ->assertDontSee('Client BProf')
            ->assertDontSee($clientB->user->email);

        $this->assertTrue(Gate::forUser($clientA->user)->allows('view', $clientA));
        $this->assertFalse(Gate::forUser($clientA->user)->allows('view', $clientB));
    }

    public function test_one_user_is_linked_to_exactly_one_client(): void
    {
        $client = Client::factory()->withAlamat()->create();

        $this->assertSame($client->id_client, $client->user->client->id_client);
        $this->assertSame($client->user_id, $client->user->id_user);

        $this->assertDatabaseHas('clients', ['user_id' => $client->user->id_user]);
    }

    public function test_client_can_change_own_password(): void
    {
        $client = Client::factory()->withAlamat()->create();

        $this->actingAs($client->user)
            ->put(route('client.profile.password.update'), [
                'current_password' => 'password',
                'password' => 'password-baru-123',
                'password_confirmation' => 'password-baru-123',
            ])
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('password-baru-123', $client->user->fresh()->password));
    }

    public function test_client_cannot_change_password_with_wrong_current_password(): void
    {
        $client = Client::factory()->withAlamat()->create();
        $original = $client->user->password;

        $this->actingAs($client->user)
            ->put(route('client.profile.password.update'), [
                'current_password' => 'password-salah',
                'password' => 'password-baru-123',
                'password_confirmation' => 'password-baru-123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertSame($original, $client->user->fresh()->password);
    }

    public function test_client_password_change_validates_confirmation(): void
    {
        $client = Client::factory()->withAlamat()->create();

        $this->actingAs($client->user)
            ->put(route('client.profile.password.update'), [
                'current_password' => 'password',
                'password' => 'password-baru-123',
                'password_confirmation' => 'beda',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_client_cannot_use_admin_write_endpoints(): void
    {
        $client = Client::factory()->withAlamat()->create();

        $this->actingAs($client->user)
            ->post(route('admin.clients.store'), [])
            ->assertForbidden();

        $this->delete(route('admin.clients.destroy', $client))->assertForbidden();
        $this->patch(route('admin.clients.restore', $client))->assertForbidden();
    }
}
