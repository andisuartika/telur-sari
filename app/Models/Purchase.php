<?php

namespace App\Models;

use App\Enums\PurchaseMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    protected $guarded = [];

    protected $casts = [
        'purchased_at' => 'date',
        'due_at' => 'date',
        'voided_at' => 'datetime',
        'total' => 'integer',
        'paid_amount' => 'integer',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PurchasePayment::class)->orderBy('paid_at')->orderBy('id');
    }

    public function method(): PurchaseMethod
    {
        return PurchaseMethod::tryFrom((string) $this->payment_method) ?? PurchaseMethod::Cash;
    }

    public function isCredit(): bool
    {
        return $this->method() === PurchaseMethod::Credit;
    }

    /** Sisa hutang ke supplier (0 untuk yang dibatalkan). */
    public function remaining(): int
    {
        return $this->voided_at ? 0 : max(0, $this->total - $this->paid_amount);
    }

    /** voided | paid | overdue | unpaid */
    public function paymentStatus(): string
    {
        return match (true) {
            (bool) $this->voided_at => 'voided',
            $this->remaining() === 0 => 'paid',
            $this->due_at !== null && $this->due_at->lt(today()) => 'overdue',
            default => 'unpaid',
        };
    }
}
