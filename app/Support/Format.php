<?php

namespace App\Support;

class Format
{
    public static function rupiah(int $amount): string
    {
        return ($amount < 0 ? '-' : '').'Rp'.number_format(abs($amount), 0, ',', '.');
    }

    /**
     * Jumlah satuan dasar menjadi teks kemasan, mis. 65 → "2 kerat 5 butir".
     * Produk tanpa kemasan ($perPack = 1) cukup "65 butir".
     */
    public static function stock(int $qty, int $perPack = 1, string $packUnit = 'kemasan', string $unit = 'unit'): string
    {
        $fmt = fn (int $n) => number_format($n, 0, ',', '.');

        if ($perPack <= 1) {
            return $fmt($qty).' '.$unit;
        }

        $packs = intdiv($qty, $perPack);
        $loose = $qty % $perPack;

        return match (true) {
            $qty === 0 => "0 {$packUnit}",
            $loose === 0 => $fmt($packs)." {$packUnit}",
            $packs === 0 => $fmt($loose)." {$unit}",
            default => $fmt($packs)." {$packUnit} {$loose} {$unit}",
        };
    }
}
