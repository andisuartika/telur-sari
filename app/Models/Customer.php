<?php

namespace App\Models;

use App\Enums\TrayType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $guarded = [];

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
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
