<?php

namespace App\Services;

use App\Enums\ProjectStatusName;
use App\Models\Project;
use App\Models\User;
use App\Support\Lookup;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProjectService
{
    private const MAX_ATTEMPTS = 5;

    public function __construct(private readonly ?ClientStateBuilder $clientState = null) {}

    private function invalidateClient(int $clientId): void
    {
        ($this->clientState ?? app(ClientStateBuilder::class))->invalidate($clientId);
    }

    /**
     * Membuat project dengan kode otomatis dan status awal draft.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Project
    {
        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            try {
                return DB::transaction(function () use ($data, $actor) {
                    $this->assertClientHasNoActiveProject((int) $data['client_id']);

                    $project = Project::create([
                        'kode_project' => $this->generateKodeProject(),
                        'client_id' => $data['client_id'],
                        'created_by' => $actor->id_user,
                        'updated_by' => $actor->id_user,
                        'status_id' => Lookup::statusId('project_statuses', ProjectStatusName::Draft->value),
                        'nama_project' => $data['nama_project'],
                        'jenis_acara' => $data['jenis_acara'] ?? null,
                        'tanggal_acara' => $data['tanggal_acara'],
                        'waktu_mulai' => $data['waktu_mulai'] ?? null,
                        'waktu_selesai' => $data['waktu_selesai'] ?? null,
                        'lokasi_acara' => $data['lokasi_acara'] ?? null,
                        'jumlah_tamu' => $data['jumlah_tamu'] ?? null,
                        'budget' => $data['budget'] ?? null,
                        'catatan_internal' => $data['catatan_internal'] ?? null,
                        'catatan_client' => $data['catatan_client'] ?? null,
                    ]);

                    $this->invalidateClient((int) $project->client_id);

                    return $project;
                });
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt === self::MAX_ATTEMPTS) {
                    throw $exception;
                }
            }
        }
    }

    /**
     * Memperbarui data project. Kode project dan status tidak diubah lewat form ini.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Project $project, array $data, User $actor): Project
    {
        return DB::transaction(function () use ($project, $data, $actor) {
            $oldClientId = (int) $project->client_id;

            if ((int) $data['client_id'] !== $oldClientId) {
                $this->assertClientHasNoActiveProject((int) $data['client_id'], $project->id_project);
            }

            $project->update([
                'client_id' => $data['client_id'],
                'updated_by' => $actor->id_user,
                'nama_project' => $data['nama_project'],
                'jenis_acara' => $data['jenis_acara'] ?? null,
                'tanggal_acara' => $data['tanggal_acara'],
                'waktu_mulai' => $data['waktu_mulai'] ?? null,
                'waktu_selesai' => $data['waktu_selesai'] ?? null,
                'lokasi_acara' => $data['lokasi_acara'] ?? null,
                'jumlah_tamu' => $data['jumlah_tamu'] ?? null,
                'budget' => $data['budget'] ?? null,
                'catatan_internal' => $data['catatan_internal'] ?? null,
                'catatan_client' => $data['catatan_client'] ?? null,
            ]);

            $this->invalidateClient($oldClientId);
            $this->invalidateClient((int) $project->client_id);

            return $project->refresh();
        });
    }

    /**
     * Transisi status project. Pembatalan wajib menyertakan alasan.
     */
    public function changeStatus(Project $project, string $status, User $actor, ?string $alasan = null): Project
    {
        return DB::transaction(function () use ($project, $status, $actor, $alasan) {
            $candidate = ProjectStatusName::tryFrom($status);

            if (! $candidate) {
                throw ValidationException::withMessages(['status' => 'Status project tidak valid.']);
            }

            if (! array_key_exists($status, $this->allowedTransitions($project))) {
                throw ValidationException::withMessages([
                    'status' => 'Transisi status ini tidak diizinkan.',
                ]);
            }

            $update = [
                'status_id' => Lookup::statusId('project_statuses', $status),
                'updated_by' => $actor->id_user,
            ];

            if ($candidate === ProjectStatusName::Dibatalkan) {
                if (blank($alasan)) {
                    throw ValidationException::withMessages([
                        'alasan' => 'Alasan pembatalan wajib diisi.',
                    ]);
                }

                $existing = $project->catatan_internal ? $project->catatan_internal."\n\n" : '';
                $update['catatan_internal'] = $existing.'[BATAL] '.$alasan;
            }

            $project->update($update);
            $this->invalidateClient((int) $project->client_id);

            return $project->refresh();
        });
    }

    /**
     * Status yang boleh dipilih dari status saat ini.
     *
     * @return array<string, string>
     */
    public function allowedTransitions(Project $project): array
    {
        $current = ProjectStatusName::tryFrom((string) $project->status?->nama_status);

        $map = [
            ProjectStatusName::Draft->value => [ProjectStatusName::Planning, ProjectStatusName::Dibatalkan],
            ProjectStatusName::Planning->value => [ProjectStatusName::Berjalan, ProjectStatusName::Dibatalkan],
            ProjectStatusName::Berjalan->value => [ProjectStatusName::Selesai, ProjectStatusName::Dibatalkan],
            ProjectStatusName::Selesai->value => [ProjectStatusName::Dibatalkan],
            ProjectStatusName::Dibatalkan->value => [],
        ];

        $allowed = $map[$current?->value ?? ''] ?? [];

        return collect($allowed)
            ->mapWithKeys(fn (ProjectStatusName $status) => [$status->value => $status->label()])
            ->all();
    }

    public function delete(Project $project, User $actor): void
    {
        DB::transaction(function () use ($project, $actor) {
            $project->update(['updated_by' => $actor->id_user]);
            $project->delete();
            $this->invalidateClient((int) $project->client_id);
        });
    }

    public function restore(Project $project, User $actor): void
    {
        DB::transaction(function () use ($project, $actor) {
            $this->assertClientHasNoActiveProject((int) $project->client_id, $project->id_project);

            $project->update(['updated_by' => $actor->id_user]);
            $project->restore();
            $this->invalidateClient((int) $project->client_id);
        });
    }

    private function assertClientHasNoActiveProject(int $clientId, ?int $ignoreProjectId = null): void
    {
        $exists = Project::query()
            ->where('client_id', $clientId)
            ->whereNotIn('status_id', [
                Lookup::statusId('project_statuses', ProjectStatusName::Selesai->value),
                Lookup::statusId('project_statuses', ProjectStatusName::Dibatalkan->value),
            ])
            ->when($ignoreProjectId, fn ($query) => $query->where('id_project', '!=', $ignoreProjectId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'client_id' => 'Client ini masih memiliki project aktif.',
            ]);
        }
    }

    /**
     * Generator kode WD-YYYY-NNN dengan retry saat bentrok unique.
     */
    protected function generateKodeProject(): string
    {
        $prefix = 'WD-'.now()->year.'-';

        $last = Project::withTrashed()
            ->where('kode_project', 'like', $prefix.'%')
            ->orderByDesc('kode_project')
            ->value('kode_project');

        $sequence = $last ? (int) substr((string) $last, -3) + 1 : 1;

        if ($sequence > 999) {
            throw new \RuntimeException('Kuota kode project untuk tahun ini sudah habis.');
        }

        return $prefix.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }
}
