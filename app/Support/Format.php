<?php

namespace App\Support;

class Format
{
    public static function rupiah(int $amount): string
    {
        return ($amount < 0 ? '-' : '').'Rp'.number_format(abs($amount), 0, ',', '.');
    }

    /** Butir menjadi teks "12 kerat 5 butir". */
    public static function stock(int $eggs, ?int $perTray = null): string
    {
        $perTray ??= config('telur.eggs_per_tray');
        $trays = intdiv($eggs, $perTray);
        $loose = $eggs % $perTray;

        return match (true) {
            $eggs === 0 => '0 kerat',
            $loose === 0 => "{$trays} kerat",
            $trays === 0 => "{$loose} butir",
            default => "{$trays} kerat {$loose} butir",
        };
    }
}
