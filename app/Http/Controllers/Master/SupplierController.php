<?php

namespace App\Http\Controllers\Master;

use App\Http\Requests\Master\SupplierRequest;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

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

    /** Detail supplier: profil, titik di peta, dan riwayat pembelian dengan supplier ini. */
    public function show(int $id): View
    {
        $supplier = Supplier::findOrFail($id);

        $active = $supplier->purchases()->whereNull('voided_at');
        $stats = [
            'count' => (clone $active)->count(),
            'total' => (int) (clone $active)->sum('total'),
            'last' => (clone $active)->max('purchased_at'),
            'debt' => (int) (clone $active)->where('payment_method', 'credit')->sum(DB::raw('total - paid_amount')),
            'overdue' => (clone $active)->where('payment_method', 'credit')->whereColumn('paid_amount', '<', 'total')->whereDate('due_at', '<', today()->toDateString())->count(),
        ];

        $purchases = $supplier->purchases()->with('batches.product')
            ->orderByDesc('purchased_at')->orderByDesc('id')
            ->paginate(10);

        return view('master.suppliers.show', compact('supplier', 'stats', 'purchases'));
    }

    protected function fields(): array
    {
        // [kolom, label, tipe, opsi, lebar]. Lebar 'half' = separuh baris di layar lebar.
        return [
            ['name', 'Nama supplier', 'text'],
            ['contact_name', 'Nama kontak (PIC)', 'text', [], 'half'],
            ['whatsapp', 'Nomor WhatsApp', 'text', [], 'half'],
            ['phone', 'Telepon', 'text', [], 'half'],
            ['payment_term_days', 'Tempo bayar (hari)', 'number', [], 'half', 'Kosong = tunai'],
            ['_lokasi', 'Lokasi', 'section'],
            ['address', 'Alamat', 'textarea'],
            ['latitude', 'Titik lokasi di peta', 'map'],
            ['_bank', 'Rekening pembayaran', 'section'],
            ['bank_name', 'Bank', 'text', [], 'half'],
            ['bank_account_no', 'Nomor rekening', 'text', [], 'half'],
            ['bank_account_name', 'Atas nama', 'text'],
            ['_lain', 'Lainnya', 'section'],
            ['notes', 'Catatan (hari panen, jadwal kirim, dll.)', 'textarea'],
            ['is_active', 'Aktif (tampil di form pembelian)', 'checkbox'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['Nama', fn (Supplier $s) => $s->name, 'name'],
            ['Kontak', fn (Supplier $s) => $this->contactCell($s), 'contact_name'],
            ['Lokasi', fn (Supplier $s) => $this->locationCell($s)],
            ['Tempo', fn (Supplier $s) => $s->payment_term_days === null ? 'Tunai' : $s->payment_term_days.' hari', 'payment_term_days'],
            ['Pembelian', fn (Supplier $s) => (string) $s->purchases_count, 'purchases_count'],
            ['Status', fn (Supplier $s) => $s->is_active ? 'Aktif' : 'Nonaktif', 'is_active'],
        ];
    }

    protected function decorate(Builder $query): Builder
    {
        return $query->withCount('purchases');
    }

    protected function searchColumns(): array
    {
        return ['name', 'contact_name', 'phone', 'whatsapp', 'address'];
    }

    protected function modalSize(): string
    {
        return 'lg';
    }

    protected function defaults(): array
    {
        return ['is_active' => true];
    }
}
