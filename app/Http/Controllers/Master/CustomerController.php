<?php

namespace App\Http\Controllers\Master;

use App\Http\Requests\Master\CustomerRequest;
use App\Models\Customer;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;

class CustomerController extends MasterController
{
    protected function model(): string
    {
        return Customer::class;
    }

    protected function requestClass(): string
    {
        return CustomerRequest::class;
    }

    protected function routeBase(): string
    {
        return 'master.customers';
    }

    protected function plural(): string
    {
        return 'Pelanggan';
    }

    protected function singular(): string
    {
        return 'Pelanggan';
    }

    protected function fields(): array
    {
        return [
            ['name', 'Nama pelanggan', 'text'],
            ['phone', 'Telepon', 'text'],
            ['address', 'Alamat', 'textarea'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['Nama', fn (Customer $c) => $c->name, 'name'],
            ['Telepon', fn (Customer $c) => $c->phone ?: '-', 'phone'],
            ['Nota', fn (Customer $c) => (string) $c->sales_count, 'sales_count'],
            ['Piutang', fn (Customer $c) => Format::rupiah((int) $c->open_total - (int) $c->open_paid)],
        ];
    }

    protected function decorate(Builder $query): Builder
    {
        return $query->withCount('sales')
            ->withSum(['sales as open_total' => fn ($q) => $q->open()], 'total')
            ->withSum(['sales as open_paid' => fn ($q) => $q->open()], 'paid_amount');
    }
}
