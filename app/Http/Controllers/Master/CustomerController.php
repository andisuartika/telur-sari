<?php

namespace App\Http\Controllers\Master;

use App\Enums\SaleStatus;
use App\Enums\TrayType;
use App\Http\Requests\Master\CustomerRequest;
use App\Models\Customer;
use App\Support\Format;
use App\Support\Receivables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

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

    /** Detail pelanggan: profil, peta, tagihan, riwayat nota dan pembayaran. */
    public function show(int $id): View
    {
        $customer = Customer::findOrFail($id);

        $live = $customer->sales()->where('status', '!=', SaleStatus::Void->value);
        $stats = [
            'count' => (clone $live)->count(),
            'total' => (int) (clone $live)->sum('total'),
            'last' => (clone $live)->max('sold_at'),
            'receivable' => (int) (clone $live)->open()->sum(DB::raw('total - paid_amount')),
            'overdue' => (int) (clone $live)->open()->whereDate('due_at', '<', today()->toDateString())->sum(DB::raw('total - paid_amount')),
            'overdue_count' => (clone $live)->open()->whereDate('due_at', '<', today()->toDateString())->count(),
        ];

        $sales = $customer->sales()->with('items.product')->orderByDesc('sold_at')->orderByDesc('id')->paginate(10);
        $payments = $customer->payments()->with('allocations.sale')->orderByDesc('paid_at')->orderByDesc('id')->limit(10)->get();
        $trays = [
            'paper' => $customer->trayBalance(TrayType::Paper),
            'plastic' => $customer->trayBalance(TrayType::Plastic),
            'recent' => $customer->trayMovements()->with('sale')->orderByDesc('moved_at')->orderByDesc('id')->limit(5)->get(),
        ];

        $open = $customer->sales()->open()->orderBy('due_at')->orderBy('sold_at')->get();
        $reminder = [
            'url' => $open->isNotEmpty() ? Receivables::whatsappUrl($customer, $open) : null,
            'last' => $customer->reminders()->with('user')->latest('created_at')->latest('id')->first(),
        ];

        return view('master.customers.show', compact('customer', 'stats', 'sales', 'payments', 'trays', 'reminder'));
    }

    protected function fields(): array
    {
        // [kolom, label, tipe, opsi, lebar]. Lebar 'half' = separuh baris di layar lebar.
        return [
            ['name', 'Nama pelanggan', 'text'],
            ['customer_type', 'Jenis pelanggan', 'select', $this->typeOptions(), 'half', '', 'local'],
            ['contact_name', 'Nama kontak (PIC)', 'text', [], 'half'],
            ['whatsapp', 'Nomor WhatsApp', 'text', [], 'half'],
            ['phone', 'Telepon', 'text', [], 'half'],
            ['_lokasi', 'Lokasi', 'section'],
            ['address', 'Alamat', 'textarea'],
            ['latitude', 'Titik lokasi di peta', 'map'],
            ['_tagihan', 'Tagihan', 'section'],
            ['payment_term_days', 'Tempo bayar (hari)', 'number', [], 'half', 'Kosong = ikut bawaan '.config('telur.default_due_days').' hari'],
            ['credit_limit', 'Batas piutang (Rp)', 'number', [], 'half', 'Kosong = tanpa batas'],
            ['_lain', 'Lainnya', 'section'],
            ['notes', 'Catatan', 'textarea'],
            ['is_active', 'Aktif (tampil di form penjualan)', 'checkbox'],
        ];
    }

    /** Jenis bawaan (config) ditambah jenis yang pernah diketik di pelanggan lain, tanpa pilihan ganda. */
    private function typeOptions(): array
    {
        $types = collect(config('telur.customer_types'))
            ->merge(Customer::whereNotNull('customer_type')->distinct()->orderBy('customer_type')->pluck('customer_type'))
            ->unique()
            ->values();

        return ['' => 'Pilih jenis...'] + $types->combine($types)->all();
    }

    protected function columns(): array
    {
        return [
            ['Nama', fn (Customer $c) => $c->name, 'name'],
            ['Jenis', fn (Customer $c) => $c->customer_type ?: '-', 'customer_type'],
            ['Kontak', fn (Customer $c) => $this->contactCell($c), 'contact_name'],
            ['Lokasi', fn (Customer $c) => $this->locationCell($c)],
            ['Nota', fn (Customer $c) => (string) $c->sales_count, 'sales_count'],
            ['Piutang', fn (Customer $c) => Format::rupiah((int) $c->open_total - (int) $c->open_paid)],
            ['Status', fn (Customer $c) => $c->is_active ? 'Aktif' : 'Nonaktif', 'is_active'],
        ];
    }

    protected function decorate(Builder $query): Builder
    {
        return $query->withCount('sales')
            ->withSum(['sales as open_total' => fn ($q) => $q->open()], 'total')
            ->withSum(['sales as open_paid' => fn ($q) => $q->open()], 'paid_amount');
    }

    protected function searchColumns(): array
    {
        return ['name', 'contact_name', 'phone', 'whatsapp', 'address'];
    }

    protected function modalSize(): string
    {
        return 'lg';
    }
}
