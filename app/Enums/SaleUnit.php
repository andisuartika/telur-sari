<?php

namespace App\Enums;

/** Satuan harga di baris penjualan: per kemasan (mis. kerat) atau per satuan dasar (mis. butir). */
enum SaleUnit: string
{
    case Pack = 'pack';
    case Base = 'base';

    public function label(): string
    {
        return match ($this) {
            self::Pack => 'Kemasan',
            self::Base => 'Satuan',
        };
    }
}
