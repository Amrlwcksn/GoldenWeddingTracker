<?php

namespace Database\Factories;

use App\Models\VendorCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VendorCategory>
 */
class VendorCategoryFactory extends Factory
{
    protected $model = VendorCategory::class;

    public function definition(): array
    {
        return [
            'nama_kategori' => 'kategori-'.fake()->unique()->slug(2),
            'deskripsi' => fake()->sentence(),
        ];
    }
}
