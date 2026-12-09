<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Models\Alamat;
use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ClientService
{
    /**
     * Membuat akun user client + data client + alamat dalam satu transaksi.
     */
    public function create(array $data): Client
    {
        return DB::transaction(function () use ($data) {
            $role = Role::where('role', RoleName::Client->value)->firstOrFail();

            $user = User::create([
                'role_id' => $role->id_role,
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
                'telpon' => $data['telpon'] ?? null,
                'is_active' => true,
            ]);

            $alamat = Alamat::create($data['alamat']);

            return Client::create([
                'user_id' => $user->id_user,
                'alamat_id' => $alamat->id_alamat,
                'nama_lengkap' => $data['nama_lengkap'],
                'nama_pasangan' => $data['nama_pasangan'] ?? null,
                'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
                'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
            ]);
        });
    }

    /**
     * Memperbarui akun user, data client, dan alamat.
     * Password hanya diubah jika diisi.
     */
    public function update(Client $client, array $data): Client
    {
        return DB::transaction(function () use ($client, $data) {
            $userData = [
                'username' => $data['username'],
                'email' => $data['email'],
                'telpon' => $data['telpon'] ?? null,
            ];

            if (filled($data['password'] ?? null)) {
                $userData['password'] = $data['password'];
            }

            $client->user->update($userData);

            $alamat = $client->alamat;

            if ($alamat) {
                $alamat->update($data['alamat']);
            } else {
                $alamat = Alamat::create($data['alamat']);
            }

            $client->update([
                'alamat_id' => $alamat->id_alamat,
                'nama_lengkap' => $data['nama_lengkap'],
                'nama_pasangan' => $data['nama_pasangan'] ?? null,
                'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
                'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
            ]);

            return $client->refresh();
        });
    }

    /**
     * Soft delete client dan nonaktifkan akun user-nya.
     */
    public function delete(Client $client): void
    {
        DB::transaction(function () use ($client) {
            $client->delete();
            $client->user?->update(['is_active' => false]);
        });
    }

    /**
     * Pulihkan client dan aktifkan kembali akun user-nya.
     */
    public function restore(Client $client): void
    {
        DB::transaction(function () use ($client) {
            $client->restore();
            $client->user?->update(['is_active' => true]);
        });
    }
}
