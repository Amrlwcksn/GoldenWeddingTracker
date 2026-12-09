<?php

namespace Database\Factories;

use App\Enums\ProjectStatusName;
use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        return [
            // Jangan sampai 999: generator kode project naik dari kode terakhir.
            'kode_project' => 'WD-'.now()->format('Y').'-'.str_pad((string) fake()->unique()->numberBetween(1, 500), 3, '0', STR_PAD_LEFT),
            'client_id' => Client::factory(),
            'created_by' => User::factory()->admin(),
            'updated_by' => null,
            'status_id' => fn () => ProjectStatus::firstOrCreate(
                ['nama_status' => ProjectStatusName::Draft->value],
                ['deskripsi' => 'Project baru', 'urutan' => 1]
            )->id_status,
            'nama_project' => 'Pernikahan '.fake()->firstName().' & '.fake()->firstName(),
            'jenis_acara' => 'Pernikahan',
            'tanggal_acara' => fake()->dateTimeBetween('now', '+1 year')->format('Y-m-d'),
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '15:00',
            'lokasi_acara' => fake()->address(),
            'jumlah_tamu' => fake()->numberBetween(100, 1000),
            'budget' => fake()->numberBetween(50_000_000, 500_000_000),
            'catatan_internal' => null,
            'catatan_client' => null,
        ];
    }
}
