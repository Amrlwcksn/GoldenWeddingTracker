<?php

namespace Database\Seeders;

use App\Models\WoBankAccount;
use Illuminate\Database\Seeder;

class WoBankAccountSeeder extends Seeder
{
    public function run(): void
    {
        if (WoBankAccount::query()->exists()) {
            return;
        }

        $default = config('gwt.wo_payment', []);

        WoBankAccount::create([
            'nama_bank' => $default['bank_name'] ?? 'BCA',
            'nomor_rekening' => $default['account_number'] ?? '8800123456',
            'atas_nama' => $default['account_holder'] ?? 'PT Golden Wedding Organizer',
            'nomor_whatsapp' => $default['whatsapp'] ?? '6281234567890',
            'is_active' => true,
            'urutan' => 1,
        ]);
    }
}
