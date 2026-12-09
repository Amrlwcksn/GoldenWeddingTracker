<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seed data minimum untuk produksi: lookup wajib + satu akun admin.
 *
 * DemoDataSeeder sengaja tidak dipanggil agar tidak ada client, project,
 * vendor, atau transaksi contoh yang masuk ke database.
 */
class AdminOnlySeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            ProjectStatusSeeder::class,
            BookingStatusSeeder::class,
            WorkStatusSeeder::class,
            PaymentStatusSeeder::class,
            DocumentTypeSeeder::class,
            VendorCategorySeeder::class,
            AdminUserSeeder::class,
            WoBankAccountSeeder::class,
        ]);
    }
}
