<?php

namespace App\Models;

use App\Support\Format;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean', 'units_per_pack' => 'integer'];

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function stock(): int
    {
        return (int) $this->batches()->sum('qty_remaining');
    }

    /** Jumlah (dalam satuan dasar) menjadi teks, mis. "12 kerat 5 butir". */
    public function format(int $qty, ?int $perPack = null): string
    {
        return Format::stock($qty, $perPack ?? $this->units_per_pack, $this->pack_unit, $this->unit);
    }

    /** Aturan konversi untuk ditampilkan, mis. "1 kerat = 30 butir". */
    public function packRule(): string
    {
        return $this->units_per_pack > 1
            ? "1 {$this->pack_unit} = {$this->units_per_pack} {$this->unit}"
            : "Satuan: {$this->unit}";
    }
}
