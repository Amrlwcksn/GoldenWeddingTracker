<?php

namespace Database\Factories;

use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VendorService>
 */
class VendorServiceFactory extends Factory
{
    protected $model = VendorService::class;

    public function definition(): array
    {
        return [
            'vendor_id' => Vendor::factory(),
            'kategori_vendor_id' => VendorCategory::factory(),
            'nama_layanan' => 'Paket '.fake()->unique()->word(),
            'deskripsi_layanan' => fake()->sentence(),
            'harga_dasar' => fake()->numberBetween(1_000_000, 100_000_000),
            'satuan' => fake()->randomElement(['per pax', 'per paket', 'per hari']),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
