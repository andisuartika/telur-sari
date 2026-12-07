<?php

namespace App\Enums;

/** Cara membayar pembelian ke supplier. Kredit berarti ada hutang yang dilunasi belakangan. */
enum PurchaseMethod: string
{
    case Cash = 'cash';
    case Transfer = 'transfer';
    case Credit = 'credit';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Tunai',
            self::Transfer => 'Transfer',
            self::Credit => 'Kredit (bayar nanti)',
        };
    }

    public function short(): string
    {
        return match ($this) {
            self::Cash => 'Tunai',
            self::Transfer => 'Transfer',
            self::Credit => 'Kredit',
        };
    }
}
