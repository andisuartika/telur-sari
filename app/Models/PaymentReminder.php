<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pengingat tagihan yang pernah dikirim ke pelanggan. */
class PaymentReminder extends Model
{
    protected $guarded = [];

    protected $casts = [
        'amount' => 'integer',
        'sale_count' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
