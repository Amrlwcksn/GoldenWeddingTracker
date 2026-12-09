<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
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
            DemoDataSeeder::class,
        ]);
    }
}
