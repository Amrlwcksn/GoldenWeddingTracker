<?php

namespace App\Enums;

enum WorkStatusName: string
{
    case BelumMulai = 'belum_mulai';
    case Proses = 'proses';
    case Selesai = 'selesai';
    case Revisi = 'revisi';

    public function label(): string
    {
        return match ($this) {
            self::BelumMulai => 'Belum Mulai',
            self::Proses => 'Proses',
            self::Selesai => 'Selesai',
            self::Revisi => 'Revisi',
        };
    }
}
