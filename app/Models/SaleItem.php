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
        'eggs_per_tray' => 'integer',
        'total_eggs' => 'integer',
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

    public function eggType(): BelongsTo
    {
        return $this->belongsTo(EggType::class);
    }
}
