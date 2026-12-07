<?php

namespace App\Http\Controllers\Master;

use App\Http\Requests\Master\ProductRequest;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Builder;

class ProductController extends MasterController
{
    protected function model(): string
    {
        return Product::class;
    }

    protected function requestClass(): string
    {
        return ProductRequest::class;
    }

    protected function routeBase(): string
    {
        return 'master.products';
    }

    protected function plural(): string
    {
        return 'Produk';
    }

    protected function singular(): string
    {
        return 'Produk';
    }

    protected function fields(): array
    {
        return [
            ['name', 'Nama produk', 'text'],
            ['unit', 'Satuan dasar (stok dihitung per satuan ini)', 'select', $this->unitOptions(), null, '', route('master.units.quick')],
            ['pack_unit', 'Satuan kemasan (pilih sama dengan satuan dasar bila tanpa kemasan)', 'select', $this->unitOptions(), null, '', route('master.units.quick')],
            ['units_per_pack', 'Isi per kemasan (jumlah satuan dasar; isi 1 bila tanpa kemasan)', 'number'],
            ['is_active', 'Aktif (tampil di stok dan form transaksi)', 'checkbox'],
        ];
    }

    /** @return list<string> Satuan aktif; satuan nonaktif tetap muncul bila masih dipakai produk yang sedang diubah. */
    private function unitOptions(): array
    {
        $current = Product::find(request()->route('id'));

        return Unit::query()
            ->where(fn ($q) => $q->where('is_active', true)->when($current, fn ($q) => $q->orWhereIn('name', [$current->unit, $current->pack_unit])))
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }

    protected function columns(): array
    {
        return [
            ['Nama', fn (Product $e) => $e->name, 'name'],
            ['Satuan', fn (Product $e) => $e->packRule(), 'unit'],
            ['Stok', fn (Product $e) => $e->format((int) $e->batches_sum_qty_remaining), 'batches_sum_qty_remaining'],
            ['Status', fn (Product $e) => $e->is_active ? 'Aktif' : 'Nonaktif', 'is_active'],
        ];
    }

    protected function decorate(Builder $query): Builder
    {
        return $query->withSum('batches', 'qty_remaining');
    }

    protected function defaults(): array
    {
        return ['is_active' => true, 'unit' => 'butir', 'pack_unit' => 'kerat', 'units_per_pack' => 1];
    }

    protected function deleteHint(): string
    {
        return ' Nonaktifkan saja lewat tombol ubah.';
    }
}
