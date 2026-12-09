<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['role' => RoleName::Admin->value, 'deskripsi' => 'Admin WO, akses penuh data operasional'],
            ['role' => RoleName::Client->value, 'deskripsi' => 'Client, hanya dapat membaca data project miliknya'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['role' => $role['role']], $role);
        }
    }
}
