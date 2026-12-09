<?php

namespace Database\Seeders;

use App\Enums\WorkStatusName;
use App\Models\WorkStatus;
use Illuminate\Database\Seeder;

class WorkStatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            ['nama_status' => WorkStatusName::BelumMulai->value, 'deskripsi' => 'Pekerjaan belum dimulai'],
            ['nama_status' => WorkStatusName::Proses->value, 'deskripsi' => 'Pekerjaan sedang diproses'],
            ['nama_status' => WorkStatusName::Selesai->value, 'deskripsi' => 'Pekerjaan selesai'],
            ['nama_status' => WorkStatusName::Revisi->value, 'deskripsi' => 'Pekerjaan dalam revisi'],
        ];

        foreach ($statuses as $status) {
            WorkStatus::updateOrCreate(['nama_status' => $status['nama_status']], $status);
        }
    }
}
