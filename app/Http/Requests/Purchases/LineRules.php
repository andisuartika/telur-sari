<?php

namespace App\Http\Requests\Purchases;

use Illuminate\Validation\Rule;

/** Aturan satu baris barang masuk (pembelian dan saldo awal memakai yang sama). */
final class LineRules
{
    /** @return array<string, array<int, mixed>> */
    public static function for(string $prefix = '', array $alsoProductIds = []): array
    {
        return [
            $prefix.'product_id' => ['required', Rule::exists('products', 'id')->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $alsoProductIds))],
            $prefix.'packs' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            $prefix.'loose_units' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            $prefix.'price_per_pack' => ['required', 'integer', 'min:0', 'max:1000000000'],
            $prefix.'suggested_price_per_pack' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
        ];
    }

    /** @return array<string, string> */
    public static function attributes(string $prefix = ''): array
    {
        return [
            $prefix.'product_id' => 'produk',
            $prefix.'packs' => 'jumlah kemasan',
            $prefix.'loose_units' => 'jumlah satuan lepas',
            $prefix.'price_per_pack' => 'harga beli',
            $prefix.'suggested_price_per_pack' => 'harga jual saran',
        ];
    }
}
