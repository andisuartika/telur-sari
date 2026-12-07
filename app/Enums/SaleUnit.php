<?php

namespace App\Enums;

enum SaleUnit: string
{
    case Tray = 'tray';
    case Egg = 'egg';

    public function label(): string
    {
        return match ($this) {
            self::Tray => 'Kerat',
            self::Egg => 'Butir',
        };
    }
}
