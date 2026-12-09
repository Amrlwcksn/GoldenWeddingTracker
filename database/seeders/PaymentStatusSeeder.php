<?php

namespace Database\Seeders;

use App\Enums\PaymentStatusName;
use App\Models\PaymentStatus;
use Illuminate\Database\Seeder;

class PaymentStatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            ['nama_status' => PaymentStatusName::BelumBayar->value, 'deskripsi' => 'Belum ada pembayaran'],
            ['nama_status' => PaymentStatusName::Sebagian->value, 'deskripsi' => 'Sudah dibayar sebagian'],
            ['nama_status' => PaymentStatusName::Lunas->value, 'deskripsi' => 'Pembayaran lunas'],
            ['nama_status' => PaymentStatusName::JatuhTempo->value, 'deskripsi' => 'Melewati jatuh tempo dan belum lunas'],
        ];

        foreach ($statuses as $status) {
            PaymentStatus::updateOrCreate(['nama_status' => $status['nama_status']], $status);
        }
    }
}
