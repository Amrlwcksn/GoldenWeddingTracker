<?php

namespace Database\Seeders;

use App\Enums\ProjectStatusName;
use App\Models\ProjectStatus;
use Illuminate\Database\Seeder;

class ProjectStatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            ['nama_status' => ProjectStatusName::Draft->value, 'deskripsi' => 'Project baru dibuat', 'urutan' => 1],
            ['nama_status' => ProjectStatusName::Planning->value, 'deskripsi' => 'Vendor mulai dikonfirmasi', 'urutan' => 2],
            ['nama_status' => ProjectStatusName::Berjalan->value, 'deskripsi' => 'Pekerjaan vendor sedang berjalan', 'urutan' => 3],
            ['nama_status' => ProjectStatusName::Selesai->value, 'deskripsi' => 'Seluruh pekerjaan selesai', 'urutan' => 4],
            ['nama_status' => ProjectStatusName::Dibatalkan->value, 'deskripsi' => 'Project dibatalkan', 'urutan' => 5],
        ];

        foreach ($statuses as $status) {
            ProjectStatus::updateOrCreate(['nama_status' => $status['nama_status']], $status);
        }
    }
}
