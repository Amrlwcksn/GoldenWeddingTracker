<?php

namespace Database\Factories;

use App\Models\Alamat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Alamat>
 */
class AlamatFactory extends Factory
{
    protected $model = Alamat::class;

    public function definition(): array
    {
        return [
            'negara' => 'Indonesia',
            'provinsi' => 'Jawa Barat',
            'kabupaten' => 'Kota Bandung',
            'kecamatan' => fake()->randomElement(['Coblong', 'Sukajadi', 'Cidadap', 'Bandung Wetan']),
            'desa' => fake()->randomElement(['Dago', 'Sukajadi', 'Hegarmanah', 'Citarum']),
            'kode_pos' => fake()->numerify('40###'),
            'jalan' => fake()->streetName(),
            'dusun' => null,
            'rt' => fake()->numerify('0#'),
            'rw' => fake()->numerify('0#'),
            'detail_alamat' => null,
        ];
    }
}
