<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Batch extends Model
{
    protected $guarded = [];

    protected $casts = [
        'received_at' => 'date',
        'units_per_pack' => 'integer',
        'qty_in' => 'integer',
        'qty_remaining' => 'integer',
        'price_per_pack' => 'integer',
        'total_cost' => 'integer',
        'cost_remaining' => 'integer',
        'suggested_price_per_pack' => 'integer',
    ];

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(StockAdjustment::class);
    }

    public function scopeAvailable(Builder $query): void
    {
        $query->where('qty_remaining', '>', 0);
    }

    /** Teks pilihan batch di form penjualan. */
    public function label(): string
    {
        $source = $this->purchase?->supplier?->name ?? 'Saldo awal';
        $product = $this->product;

        return sprintf(
            '%s · %s · modal Rp%s/%s · sisa %s',
            $this->received_at->format('d/m/Y'),
            $source,
            number_format($this->price_per_pack, 0, ',', '.'),
            $this->units_per_pack > 1 ? $product->pack_unit : $product->unit,
            $product->format($this->qty_remaining, $this->units_per_pack),
        );
    }
}
