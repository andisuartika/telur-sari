@extends('layouts.app')

@section('title', 'Pembelian')
@section('heading', '')

@section('content')
@use('App\Support\Format')
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h4 class="text-2xl font-bold m-0">Pembelian</h4>
        <p class="text-slate-500 mt-1 mb-0">Barang yang dibeli dari supplier. Setiap barang menjadi batch stok.</p>
    </div>
    @can('purchases.create')
        <a href="{{ route('purchases.create') }}" data-modal-url="{{ route('purchases.create') }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-add-line text-lg"></i>Catat pembelian</a>
    @endcan
</div>

<div class="grid sm:grid-cols-2 gap-4 mb-6">
    <div class="rounded-xl bg-white border border-gray-100 shadow-sm p-5">
        <p class="text-sm text-slate-500 m-0">Jumlah nota{{ $status === 'voided' ? ' aktif' : '' }}</p>
        <p class="text-2xl font-extrabold m-0 mt-1">{{ number_format($summary['count'], 0, ',', '.') }}</p>
    </div>
    <div class="rounded-xl bg-white border border-gray-100 shadow-sm p-5">
        <p class="text-sm text-slate-500 m-0">Total belanja</p>
        <p class="text-2xl font-extrabold m-0 mt-1">{{ Format::rupiah($summary['total']) }}</p>
    </div>
</div>

<div class="rounded-xl bg-white border border-gray-100 shadow-sm">
    @include('partials.table-toolbar', ['placeholder' => 'Cari nomor nota atau supplier...', 'filtersView' => 'purchases._filters'])

    @if ($purchases->isEmpty())
        <div class="text-center text-slate-400 py-14">
            <i class="ri-inbox-line text-4xl"></i>
            <p class="mt-2 mb-0">{{ $search !== '' || $status !== 'all' || $from || $to ? 'Tidak ada pembelian yang cocok dengan filter.' : 'Belum ada pembelian.' }}</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                        @include('partials.sort-th', ['label' => 'Tanggal', 'key' => 'purchased_at'])
                        @include('partials.sort-th', ['label' => 'No. nota', 'key' => 'invoice_no'])
                        @include('partials.sort-th', ['label' => 'Supplier', 'key' => 'supplier'])
                        <th class="text-start font-semibold py-3 px-4 whitespace-nowrap">Barang</th>
                        @include('partials.sort-th', ['label' => 'Total', 'key' => 'total'])
                        @include('partials.sort-th', ['label' => 'Status', 'key' => 'status'])
                        <th class="text-end font-semibold py-3 px-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($purchases as $p)
                        <tr class="border-t border-gray-100 hover:bg-gray-50/60 {{ $p->voided_at ? 'text-slate-400' : '' }}">
                            <td class="py-3 px-4 whitespace-nowrap">{{ $p->purchased_at->format('d/m/Y') }}</td>
                            <td class="py-3 px-4">{{ $p->invoice_no ?: '-' }}</td>
                            <td class="py-3 px-4 font-semibold"><a href="{{ route('master.suppliers.show', $p->supplier_id) }}" class="hover:text-primary">{{ $p->supplier->name }}</a></td>
                            <td class="py-3 px-4 max-w-xs">
                                <span class="block truncate" title="{{ $p->batches->map(fn ($b) => $b->product->name.' '.$b->product->format($b->qty_in, $b->units_per_pack))->implode(', ') }}">
                                    {{ $p->batches->map(fn ($b) => $b->product->name.' '.$b->product->format($b->qty_in, $b->units_per_pack))->implode(', ') }}
                                </span>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap font-semibold {{ $p->voided_at ? 'line-through' : '' }}">{{ Format::rupiah($p->total) }}</td>
                            <td class="py-3 px-4">
                                @if ($p->voided_at)
                                    <span class="text-xs font-semibold rounded-full px-2.5 py-1 bg-rose-50 text-rose-600">Dibatalkan</span>
                                @else
                                    <span class="text-xs font-semibold rounded-full px-2.5 py-1 bg-emerald-50 text-emerald-600">Aktif</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-end">
                                <a href="{{ route('purchases.show', $p->id) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-indigo-50 text-primary hover:bg-indigo-100"><i class="ri-eye-line"></i>Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 p-4 border-t border-gray-100 text-sm text-slate-500">
            <span>Menampilkan {{ $purchases->firstItem() }}–{{ $purchases->lastItem() }} dari {{ number_format($purchases->total(), 0, ',', '.') }}</span>
            @if ($purchases->hasPages())
                <div>{{ $purchases->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection
