<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $guarded = [];

    protected $casts = [
        'spent_at' => 'date',
        'amount' => 'integer',
        'method' => PaymentMethod::class,
        'voided_at' => 'datetime',
    ];

    /** Pengeluaran yang tidak dibatalkan (yang dihitung di laporan). */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('voided_at');
    }

    /** Kategori bawaan ditambah yang pernah dipakai, untuk pilihan di form dan filter. */
    public static function categories(): array
    {
        return collect(config('telur.expense_categories'))
            ->merge(static::query()->distinct()->orderBy('category')->pluck('category'))
            ->unique()->values()->all();
    }
}
