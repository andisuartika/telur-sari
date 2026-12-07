<?php

namespace App\Models;

use App\Enums\TrayType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrayMovement extends Model
{
    protected $guarded = [];

    protected $casts = [
        'moved_at' => 'date',
        'tray_type' => TrayType::class,
        'qty_out' => 'integer',
        'qty_in' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }
}
