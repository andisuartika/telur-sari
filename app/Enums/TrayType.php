<?php

namespace App\Enums;

enum TrayType: string
{
    case Paper = 'paper';
    case Plastic = 'plastic';

    public function label(): string
    {
        return match ($this) {
            self::Paper => 'Krat kertas',
            self::Plastic => 'Krat plastik',
        };
    }
}
