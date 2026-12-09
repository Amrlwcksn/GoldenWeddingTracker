<?php

namespace Database\Factories;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'role_id' => fn () => Role::firstOrCreate(
                ['role' => RoleName::Admin->value],
                ['deskripsi' => 'Admin WO']
            )->id_role,
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('password'),
            'telpon' => fake()->numerify('08##########'),
            'is_active' => true,
            'last_login_at' => null,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::firstOrCreate(
                ['role' => RoleName::Admin->value],
                ['deskripsi' => 'Admin WO']
            )->id_role,
        ]);
    }

    public function client(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::firstOrCreate(
                ['role' => RoleName::Client->value],
                ['deskripsi' => 'Client']
            )->id_role,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
