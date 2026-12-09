<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

final class SystemResetService
{
    /**
     * Ringkasan jumlah data yang tersimpan saat ini (termasuk data soft-deleted).
     *
     * @return array<string, int>
     */
    public function summary(): array
    {
        $adminRoleId = $this->adminRoleId();

        return [
            'admin_users' => $adminRoleId
                ? DB::table('users')->where('role_id', $adminRoleId)->count()
                : 0,
            'client_users' => $adminRoleId
                ? DB::table('users')->where('role_id', '!=', $adminRoleId)->count()
                : DB::table('users')->count(),
            'clients' => DB::table('clients')->count(),
            'projects' => DB::table('projects')->count(),
            'vendors' => DB::table('vendors')->count(),
            'vendor_services' => DB::table('vendor_services')->count(),
            'assignments' => DB::table('project_vendors')->count(),
            'progress_updates' => DB::table('vendor_progress_updates')->count(),
            'media' => DB::table('vendor_update_media')->count(),
            'documents' => DB::table('project_vendor_documents')->count(),
            'payments' => DB::table('project_vendor_payments')->count(),
        ];
    }

    /**
     * Hapus seluruh data transaksi & master (termasuk soft-deleted) serta file privat,
     * sambil mempertahankan tabel lookup dan seluruh akun admin.
     *
     * @return array<string, int> Jumlah baris yang dihapus per kelompok.
     */
    public function resetAllExceptAdmins(User $actor): array
    {
        $adminRoleId = $this->adminRoleId();

        if (! $adminRoleId) {
            throw new \RuntimeException('Role admin tidak ditemukan; reset dibatalkan demi keamanan.');
        }

        $deleted = DB::transaction(function () use ($adminRoleId) {
            $counts = [
                'payments' => DB::table('project_vendor_payments')->delete(),
                'documents' => DB::table('project_vendor_documents')->delete(),
                'media' => DB::table('vendor_update_media')->delete(),
                'progress_updates' => DB::table('vendor_progress_updates')->delete(),
                'assignments' => DB::table('project_vendors')->delete(),
                'projects' => DB::table('projects')->delete(),
                'vendor_services' => DB::table('vendor_services')->delete(),
                'vendors' => DB::table('vendors')->delete(),
                'clients' => DB::table('clients')->delete(),
                'alamat' => DB::table('alamat')->delete(),
                'client_users' => DB::table('users')
                    ->where('role_id', '!=', $adminRoleId)
                    ->delete(),
            ];

            return $counts;
        });

        Storage::disk('local')->deleteDirectory('documents');
        Storage::disk('local')->deleteDirectory('media');

        Cache::flush();

        Log::warning('Admin melakukan reset seluruh data aplikasi.', [
            'admin_id' => $actor->id_user,
            'admin_email' => $actor->email,
            'deleted' => $deleted,
        ]);

        return $deleted;
    }

    private function adminRoleId(): ?int
    {
        $id = DB::table('roles')
            ->where('role', RoleName::Admin->value)
            ->value('id_role');

        return $id !== null ? (int) $id : null;
    }
}
