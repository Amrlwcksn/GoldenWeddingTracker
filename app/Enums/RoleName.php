<?php

namespace App\Enums;

enum RoleName: string
{
    case Admin = 'admin';
    case Client = 'client';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin WO',
            self::Client => 'Client',
        };
    }
}
