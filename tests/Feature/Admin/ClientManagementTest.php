<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleName;
use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClientManagementTest extends TestCase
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
    private function payload(array $overrides = []): array
    {
        $data = [
            'username' => 'client.baru',
            'email' => 'client.baru@example.com',
            'telpon' => '081234567890',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
            'nama_lengkap' => 'Client Baru',
            'nama_pasangan' => 'Pasangan Baru',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '1995-05-20',
            'alamat' => [
                'negara' => 'Indonesia',
                'provinsi' => 'Jawa Barat',
                'kabupaten' => 'Kota Bandung',
                'kecamatan' => 'Coblong',
                'desa' => 'Dago',
                'kode_pos' => '40135',
                'jalan' => 'Jl. Riau No. 10',
                'dusun' => null,
                'rt' => '01',
                'rw' => '02',
                'detail_alamat' => 'Dekat kampus',
            ],
        ];

        foreach ($overrides as $key => $value) {
            if ($key === 'alamat' && is_array($value)) {
                $data['alamat'] = array_merge($data['alamat'], $value);
            } else {
                $data[$key] = $value;
            }
        }

        return $data;
    }

    /**
     * Meniru body form browser: alamat[provinsi], bukan alamat.provinsi.
     *
     * @param  array<string, mixed>  $data
     */
    private function browserFormBody(array $data): string
    {
        $flat = [];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                foreach ($value as $child => $childValue) {
                    $flat["{$key}[{$child}]"] = $childValue;
                }
            } else {
                $flat[$key] = $value;
            }
        }

        return http_build_query($flat);
    }

    public function test_create_form_uses_bracket_notation_for_nested_address_fields(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.clients.create'))
            ->assertOk()
            ->assertSee('name="alamat[provinsi]"', false)
            ->assertSee('name="alamat[detail_alamat]"', false)
            ->assertDontSee('name="alamat.provinsi"', false);
    }

    public function test_admin_can_create_client_from_browser_style_form_submission(): void
    {
        $this->actingAs($this->admin());

        // parse_str meniru cara PHP mem-parsing name="alamat[provinsi]" dari browser.
        parse_str($this->browserFormBody($this->payload()), $submitted);

        $response = $this->post(route('admin.clients.store'), $submitted);

        $client = Client::where('nama_lengkap', 'Client Baru')->firstOrFail();

        $response->assertRedirect(route('admin.clients.show', $client))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clients', [
            'id_client' => $client->id_client,
            'nama_lengkap' => 'Client Baru',
            'alamat_id' => $client->alamat_id,
        ]);
        $this->assertDatabaseHas('alamat', [
            'id_alamat' => $client->alamat_id,
            'provinsi' => 'Jawa Barat',
            'kabupaten' => 'Kota Bandung',
            'kecamatan' => 'Coblong',
            'desa' => 'Dago',
        ]);
    }

    public function test_admin_can_open_client_pages(): void
    {
        $client = Client::factory()->withAlamat()->create(['nama_lengkap' => 'Andi Pratama']);

        $this->actingAs($this->admin())
            ->get(route('admin.clients.index'))
            ->assertOk()
            ->assertSee('Andi Pratama')
            ->assertSee('Tambah Client');

        $this->get(route('admin.clients.create'))->assertOk()->assertSee('Akun client');

        $this->get(route('admin.clients.show', $client))
            ->assertOk()
            ->assertSee('Andi Pratama')
            ->assertSee($client->alamat->provinsi);

        $this->get(route('admin.clients.edit', $client))
            ->assertOk()
            ->assertSee('Simpan perubahan');
    }

    public function test_admin_can_create_client_with_user_and_address_in_one_transaction(): void
    {
        $response = $this->actingAs($this->admin())
            ->post(route('admin.clients.store'), $this->payload());

        $client = Client::where('nama_lengkap', 'Client Baru')->firstOrFail();
        $user = $client->user;

        $response->assertRedirect(route('admin.clients.show', $client))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id_user' => $user->id_user,
            'username' => 'client.baru',
            'email' => 'client.baru@example.com',
            'telpon' => '081234567890',
            'is_active' => 1,
            'role_id' => Role::where('role', RoleName::Client->value)->firstOrFail()->id_role,
        ]);
        $this->assertTrue(Hash::check('password-baru', $user->password));

        $this->assertDatabaseHas('alamat', [
            'id_alamat' => $client->alamat_id,
            'provinsi' => 'Jawa Barat',
            'kabupaten' => 'Kota Bandung',
            'kecamatan' => 'Coblong',
            'desa' => 'Dago',
            'kode_pos' => '40135',
        ]);

        $this->assertDatabaseHas('clients', [
            'id_client' => $client->id_client,
            'user_id' => $user->id_user,
            'nama_pasangan' => 'Pasangan Baru',
            'tanggal_lahir' => '1995-05-20',
        ]);
    }

    public function test_client_creation_validates_required_fields(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.clients.store'), [])
            ->assertSessionHasErrors([
                'username',
                'email',
                'password',
                'nama_lengkap',
                'alamat.provinsi',
                'alamat.kabupaten',
                'alamat.kecamatan',
                'alamat.desa',
            ]);
    }

    public function test_client_creation_rejects_duplicate_username_and_email(): void
    {
        $existing = Client::factory()->withAlamat()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.clients.store'), $this->payload([
                'username' => $existing->user->username,
            ]))
            ->assertSessionHasErrors('username');

        $this->post(route('admin.clients.store'), $this->payload([
            'email' => $existing->user->email,
        ]))
            ->assertSessionHasErrors('email');
    }

    public function test_admin_can_update_client_and_address_without_changing_password(): void
    {
        $client = Client::factory()->withAlamat()->create();
        $originalPassword = $client->user->password;

        $this->actingAs($this->admin())
            ->put(route('admin.clients.update', $client), $this->payload([
                'username' => 'client.update',
                'email' => 'client.update@example.com',
                'nama_lengkap' => 'Client Diubah',
                'password' => '',
                'password_confirmation' => '',
                'alamat' => ['provinsi' => 'Jawa Tengah', 'kabupaten' => 'Kota Semarang'],
            ]))
            ->assertRedirect(route('admin.clients.show', $client))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id_user' => $client->user_id,
            'username' => 'client.update',
            'email' => 'client.update@example.com',
        ]);
        $this->assertSame($originalPassword, $client->user->fresh()->password);
        $this->assertDatabaseHas('clients', [
            'id_client' => $client->id_client,
            'nama_lengkap' => 'Client Diubah',
        ]);
        $this->assertDatabaseHas('alamat', [
            'id_alamat' => $client->alamat_id,
            'provinsi' => 'Jawa Tengah',
            'kabupaten' => 'Kota Semarang',
        ]);
    }

    public function test_admin_can_set_new_temporary_password(): void
    {
        $client = Client::factory()->withAlamat()->create();

        $this->actingAs($this->admin())
            ->put(route('admin.clients.update', $client), $this->payload([
                'password' => 'password-ganti',
                'password_confirmation' => 'password-ganti',
            ]))
            ->assertRedirect(route('admin.clients.show', $client));

        $this->assertTrue(Hash::check('password-ganti', $client->user->fresh()->password));
    }

    public function test_admin_can_soft_delete_and_restore_client(): void
    {
        $client = Client::factory()->withAlamat()->create(['nama_lengkap' => 'Client Hapus']);

        $this->actingAs($this->admin())
            ->delete(route('admin.clients.destroy', $client))
            ->assertRedirect(route('admin.clients.index'));

        $this->assertSoftDeleted('clients', ['id_client' => $client->id_client]);
        $this->assertFalse((bool) $client->user->fresh()->is_active);

        $this->get(route('admin.clients.index'))
            ->assertOk()
            ->assertDontSee('Client Hapus');

        $this->get(route('admin.clients.index', ['status' => 'deleted']))
            ->assertOk()
            ->assertSee('Client Hapus');

        $this->patch(route('admin.clients.restore', $client))
            ->assertRedirect(route('admin.clients.index', ['status' => 'deleted']));

        $this->assertNotSoftDeleted('clients', ['id_client' => $client->id_client]);
        $this->assertTrue((bool) $client->user->fresh()->is_active);
    }

    public function test_admin_can_search_client_by_name_email_and_phone(): void
    {
        $client = Client::factory()->withAlamat()->create([
            'nama_lengkap' => 'Nama Unik Test',
        ]);
        $client->user->update([
            'email' => 'email.unik@example.com',
            'telpon' => '081999888777',
        ]);

        Client::factory()->withAlamat()->create(['nama_lengkap' => 'Client Lain']);

        $this->actingAs($this->admin());

        foreach (['Nama Unik', 'email.unik', '081999888777'] as $keyword) {
            $this->get(route('admin.clients.index', ['q' => $keyword]))
                ->assertOk()
                ->assertSee('Nama Unik Test')
                ->assertDontSee('Client Lain');
        }
    }

    public function test_client_cannot_manage_clients(): void
    {
        $client = Client::factory()->withAlamat()->create();
        $other = Client::factory()->withAlamat()->create();

        $this->actingAs($client->user);

        $this->get(route('admin.clients.index'))->assertForbidden();
        $this->get(route('admin.clients.create'))->assertForbidden();
        $this->get(route('admin.clients.show', $other))->assertForbidden();
        $this->post(route('admin.clients.store'), $this->payload())->assertForbidden();
        $this->put(route('admin.clients.update', $client), $this->payload())->assertForbidden();
        $this->delete(route('admin.clients.destroy', $client))->assertForbidden();
    }
}
