<?php

namespace App\Models;

use App\Enums\SaleUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'unit' => SaleUnit::class,
        'quantity' => 'integer',
        'units_per_pack' => 'integer',
        'total_units' => 'integer',
        'unit_price' => 'integer',
        'subtotal' => 'integer',
        'cost' => 'integer',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
