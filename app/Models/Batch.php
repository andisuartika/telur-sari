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
        'eggs_per_tray' => 'integer',
        'qty_in' => 'integer',
        'qty_remaining' => 'integer',
        'price_per_tray' => 'integer',
        'total_cost' => 'integer',
        'cost_remaining' => 'integer',
        'suggested_price_per_tray' => 'integer',
    ];

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function eggType(): BelongsTo
    {
        return $this->belongsTo(EggType::class);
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
        $trays = intdiv($this->qty_remaining, $this->eggs_per_tray);
        $loose = $this->qty_remaining % $this->eggs_per_tray;

        return sprintf(
            '%s · %s · modal Rp%s/kerat · sisa %d kerat %d butir',
            $this->received_at->format('d/m/Y'),
            $source,
            number_format($this->price_per_tray, 0, ',', '.'),
            $trays,
            $loose,
        );
    }
}
