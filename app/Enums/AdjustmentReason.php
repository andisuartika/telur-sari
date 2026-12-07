<?php

namespace App\Enums;

enum AdjustmentReason: string
{
    case Cracked = 'cracked';
    case Rotten = 'rotten';
    case Opname = 'opname';

    public function label(): string
    {
        return match ($this) {
            self::Cracked => 'Retak / pecah',
            self::Rotten => 'Busuk',
            self::Opname => 'Selisih hitung fisik',
        };
    }
}
