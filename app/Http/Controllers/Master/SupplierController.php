<?php

namespace App\Http\Controllers\Master;

use App\Http\Requests\Master\SupplierRequest;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;

class SupplierController extends MasterController
{
    protected function model(): string
    {
        return Supplier::class;
    }

    protected function requestClass(): string
    {
        return SupplierRequest::class;
    }

    protected function routeBase(): string
    {
        return 'master.suppliers';
    }

    protected function plural(): string
    {
        return 'Supplier';
    }

    protected function singular(): string
    {
        return 'Supplier';
    }

    protected function fields(): array
    {
        return [
            ['name', 'Nama supplier', 'text'],
            ['phone', 'Telepon', 'text'],
            ['address', 'Alamat', 'textarea'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['Nama', fn (Supplier $s) => $s->name, 'name'],
            ['Telepon', fn (Supplier $s) => $s->phone ?: '-', 'phone'],
            ['Alamat', fn (Supplier $s) => $s->address ?: '-'],
            ['Pembelian', fn (Supplier $s) => (string) $s->purchases_count, 'purchases_count'],
        ];
    }

    protected function decorate(Builder $query): Builder
    {
        return $query->withCount('purchases');
    }
}
