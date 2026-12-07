<?php

namespace App\Models;

use App\Enums\TrayType;
use App\Models\Concerns\HasContactInfo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasContactInfo;

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
        'payment_term_days' => 'integer',
        'credit_limit' => 'integer',
    ];

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function trayMovements(): HasMany
    {
        return $this->hasMany(TrayMovement::class);
    }

    /** Sisa tagihan pelanggan ini. */
    public function outstanding(): int
    {
        return (int) $this->sales()->open()->sum('total') - (int) $this->sales()->open()->sum('paid_amount');
    }

    /** Krat yang masih ada di pelanggan. */
    public function trayBalance(TrayType $type): int
    {
        $rows = $this->trayMovements()->where('tray_type', $type->value);

        return (int) (clone $rows)->sum('qty_out') - (int) (clone $rows)->sum('qty_in');
    }
}
