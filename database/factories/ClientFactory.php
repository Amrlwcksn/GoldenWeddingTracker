<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    protected $model = Client::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->client(),
            'alamat_id' => null,
            'nama_lengkap' => fake()->name(),
            'nama_pasangan' => fake()->name(),
            'jenis_kelamin' => fake()->randomElement(['Laki-laki', 'Perempuan']),
            'tanggal_lahir' => fake()->dateTimeBetween('-40 years', '-20 years')->format('Y-m-d'),
        ];
    }

    public function withAlamat(): static
    {
        return $this->state(fn () => [
            'alamat_id' => AlamatFactory::new(),
        ]);
    }
}
