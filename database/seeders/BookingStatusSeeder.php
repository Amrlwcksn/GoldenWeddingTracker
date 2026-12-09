<?php

namespace Database\Seeders;

use App\Enums\BookingStatusName;
use App\Models\BookingStatus;
use Illuminate\Database\Seeder;

class BookingStatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            ['nama_status' => BookingStatusName::Pending->value, 'deskripsi' => 'Menunggu konfirmasi'],
            ['nama_status' => BookingStatusName::Confirmed->value, 'deskripsi' => 'Sudah dikonfirmasi'],
            ['nama_status' => BookingStatusName::Cancelled->value, 'deskripsi' => 'Booking dibatalkan'],
            ['nama_status' => BookingStatusName::Completed->value, 'deskripsi' => 'Pekerjaan selesai'],
        ];

        foreach ($statuses as $status) {
            BookingStatus::updateOrCreate(['nama_status' => $status['nama_status']], $status);
        }
    }
}
