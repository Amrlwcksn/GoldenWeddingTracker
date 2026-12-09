<?php

namespace App\Enums;

enum DocumentTypeName: string
{
    case Kontrak = 'kontrak';
    case Invoice = 'invoice';
    case Kwitansi = 'kwitansi';
    case BuktiTransfer = 'bukti_transfer';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Kontrak => 'Kontrak',
            self::Invoice => 'Invoice',
            self::Kwitansi => 'Kwitansi',
            self::BuktiTransfer => 'Bukti Transfer',
            self::Lainnya => 'Lainnya',
        };
    }
}
