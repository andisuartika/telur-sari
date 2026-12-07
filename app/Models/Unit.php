<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Master satuan (butir, kerat, kg, karung, ...). Produk menyimpan namanya sebagai teks. */
class Unit extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    /** Jumlah produk yang memakai satuan ini (dasar atau kemasan). */
    public function productCount(): int
    {
        return Product::where('unit', $this->name)->orWhere('pack_unit', $this->name)->count();
    }
}
