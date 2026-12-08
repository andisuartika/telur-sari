<?php

namespace App\Models;

use App\Enums\TrayType;
use Illuminate\Database\Eloquent\Builder;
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

    /** Subquery saldo krat satu jenis per pelanggan, untuk addSelect di query pelanggan. */
    public static function balanceQuery(TrayType $type): Builder
    {
        return static::query()
            ->selectRaw('coalesce(sum(qty_out), 0) - coalesce(sum(qty_in), 0)')
            ->whereColumn('tray_movements.customer_id', 'customers.id')
            ->where('tray_type', $type->value);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }
}
