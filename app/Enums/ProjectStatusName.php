<?php

namespace App\Enums;

enum ProjectStatusName: string
{
    case Draft = 'draft';
    case Planning = 'planning';
    case Berjalan = 'berjalan';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Planning => 'Perencanaan',
            self::Berjalan => 'Berjalan',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }
}
