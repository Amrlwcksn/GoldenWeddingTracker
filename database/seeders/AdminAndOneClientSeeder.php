<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Alamat;
use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seed data starter: lookup wajib + 1 akun admin + 1 akun client saja.
 *
 * Cocok dipakai saat ingin mencoba alur login Admin dan Client dari nol
 * tanpa data demo project atau vendor.
 */
class AdminAndOneClientSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AdminOnlySeeder::class);

        $clientRoleId = Role::where('role', RoleName::Client->value)->value('id_role');

        if (! $clientRoleId) {
            return;
        }

        DB::transaction(function () use ($clientRoleId) {
            $user = User::updateOrCreate(
                ['email' => 'client@goldenwedding.id'],
                [
                    'role_id' => $clientRoleId,
                    'username' => 'client1',
                    'password' => 'password',
                    'telpon' => '081234567890',
                    'is_active' => true,
                ]
            );

            if ($user->client()->exists()) {
                return;
            }

            $alamat = Alamat::create([
                'negara' => 'Indonesia',
                'provinsi' => 'DKI Jakarta',
                'kabupaten' => 'Jakarta Pusat',
                'kecamatan' => 'Menteng',
                'desa' => 'Menteng',
                'kode_pos' => '10310',
                'jalan' => 'Jl. Melati No. 10',
                'detail_alamat' => 'Dekat Taman Menteng',
            ]);

            Client::create([
                'user_id' => $user->id_user,
                'alamat_id' => $alamat->id_alamat,
                'nama_lengkap' => 'Andi Pratama',
                'nama_pasangan' => 'Sari Dewi',
                'jenis_kelamin' => 'L',
                'tanggal_lahir' => '1997-05-14',
            ]);
        });
    }
}
