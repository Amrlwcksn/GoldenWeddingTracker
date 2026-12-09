<?php

namespace App\Enums;

enum PaymentStatusName: string
{
    case BelumBayar = 'belum_bayar';
    case Sebagian = 'sebagian';
    case Lunas = 'lunas';
    case JatuhTempo = 'jatuh_tempo';

    public function label(): string
    {
        return match ($this) {
            self::BelumBayar => 'Belum Bayar',
            self::Sebagian => 'Sebagian',
            self::Lunas => 'Lunas',
            self::JatuhTempo => 'Jatuh Tempo',
        };
    }
}
