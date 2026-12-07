<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EggType extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function stock(): int
    {
        return (int) $this->batches()->sum('qty_remaining');
    }
}
