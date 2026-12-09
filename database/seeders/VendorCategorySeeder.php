<?php

namespace Database\Seeders;

use App\Models\VendorCategory;
use Illuminate\Database\Seeder;

class VendorCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['nama_kategori' => 'catering', 'deskripsi' => 'Katering dan makanan'],
            ['nama_kategori' => 'dekorasi', 'deskripsi' => 'Dekorasi dan tata panggung'],
            ['nama_kategori' => 'foto', 'deskripsi' => 'Fotografi dan videografi'],
            ['nama_kategori' => 'musik', 'deskripsi' => 'Musik dan hiburan'],
            ['nama_kategori' => 'mua', 'deskripsi' => 'Make up artist'],
            ['nama_kategori' => 'venue', 'deskripsi' => 'Lokasi acara'],
        ];

        foreach ($categories as $category) {
            VendorCategory::updateOrCreate(['nama_kategori' => $category['nama_kategori']], $category);
        }
    }
}
