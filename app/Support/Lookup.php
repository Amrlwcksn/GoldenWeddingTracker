<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class Lookup
{
    /**
     * Resolve id_status dari tabel lookup berdasarkan nama_status.
     */
    public static function statusId(string $table, string $name): int
    {
        $id = Cache::rememberForever(
            "lookup:{$table}:{$name}",
            fn () => DB::table($table)->where('nama_status', $name)->value('id_status')
        );

        if ($id === null) {
            throw new \RuntimeException("Lookup {$table}.{$name} tidak ditemukan. Jalankan seeder lookup.");
        }

        return (int) $id;
    }

    /**
     * Ambil nama_status dari tabel lookup berdasarkan id.
     */
    public static function statusName(string $table, int $id): ?string
    {
        return Cache::rememberForever(
            "lookup:{$table}:id:{$id}",
            fn () => DB::table($table)->where('id_status', $id)->value('nama_status')
        );
    }
}
