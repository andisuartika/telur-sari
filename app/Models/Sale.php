<?php

namespace App\Models;

use App\Enums\SaleStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    protected $guarded = [];

    protected $casts = [
        'sold_at' => 'date',
        'due_at' => 'date',
        'voided_at' => 'datetime',
        'status' => SaleStatus::class,
        'total' => 'integer',
        'paid_amount' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    /** Nota yang masih punya tagihan. */
    public function trayMovements(): HasMany
    {
        return $this->hasMany(TrayMovement::class);
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', [SaleStatus::Unpaid->value, SaleStatus::Partial->value]);
    }

    public function remaining(): int
    {
        return $this->status === SaleStatus::Void ? 0 : $this->total - $this->paid_amount;
    }

    /** voided | paid | overdue | partial | unpaid */
    public function paymentStatus(): string
    {
        return match (true) {
            $this->status === SaleStatus::Void => 'voided',
            $this->status === SaleStatus::Paid => 'paid',
            $this->due_at !== null && $this->due_at->lt(today()) => 'overdue',
            $this->status === SaleStatus::Partial => 'partial',
            default => 'unpaid',
        };
    }

    /** Hitung ulang jumlah terbayar dari pembayaran yang tidak dibatalkan. */
    public function refreshPayment(): void
    {
        $paid = (int) $this->allocations()
            ->whereHas('payment', fn (Builder $q) => $q->whereNull('voided_at'))
            ->sum('amount');

        $this->update([
            'paid_amount' => $paid,
            'status' => match (true) {
                $paid >= $this->total => SaleStatus::Paid,
                $paid > 0 => SaleStatus::Partial,
                default => SaleStatus::Unpaid,
            },
        ]);
    }
}
