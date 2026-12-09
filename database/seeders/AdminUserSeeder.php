<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::where('role', RoleName::Admin->value)->firstOrFail();

        User::updateOrCreate(
            ['email' => config('gwt.admin.email')],
            [
                'role_id' => $role->id_role,
                'username' => config('gwt.admin.username'),
                'password' => config('gwt.admin.password'),
                'telpon' => null,
                'is_active' => true,
            ]
        );
    }
}
