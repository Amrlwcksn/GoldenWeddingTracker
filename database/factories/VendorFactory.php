<?php

namespace Database\Factories;

use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vendor>
 */
class VendorFactory extends Factory
{
    protected $model = Vendor::class;

    public function definition(): array
    {
        return [
            'nama_vendor' => fake()->company().' '.fake()->unique()->numberBetween(1, 9999),
            'nama_kontak' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'telepon' => fake()->numerify('08##########'),
            'alamat' => fake()->address(),
            'deskripsi' => fake()->sentence(),
            'nama_bank' => fake()->randomElement(['BCA', 'BNI', 'BRI', 'Mandiri']),
            'nomor_rekening' => fake()->numerify('##########'),
            'atas_nama' => fake()->name(),
            'npwp' => fake()->numerify('##.###.###.#-###.###'),
            'status_aktif' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status_aktif' => false]);
    }
}
