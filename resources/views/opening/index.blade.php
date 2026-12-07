@extends('layouts.app')

@section('title', 'Saldo awal')
@section('heading', '')

@section('content')
@use('App\Support\Format')
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h4 class="text-2xl font-bold m-0">Saldo awal</h4>
        <p class="text-slate-500 mt-1 mb-0">Stok yang sudah ada saat sistem mulai dipakai. Bukan pembelian, jadi tidak masuk total belanja.</p>
    </div>
    @can('purchases.create')
        <a href="{{ route('opening.create') }}" data-modal-url="{{ route('opening.create') }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-add-line text-lg"></i>Tambah saldo awal</a>
    @endcan
</div>

<div class="rounded-xl bg-white border border-gray-100 shadow-sm">
    @include('partials.table-toolbar', ['placeholder' => 'Cari produk...'])

    @if ($batches->isEmpty())
        <div class="text-center text-slate-400 py-14">
            <i class="ri-inbox-line text-4xl"></i>
            <p class="mt-2 mb-0">{{ $search !== '' ? 'Tidak ada hasil untuk "'.$search.'".' : 'Belum ada saldo awal.' }}</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                        @include('partials.sort-th', ['label' => 'Tanggal', 'key' => 'received_at'])
                        @include('partials.sort-th', ['label' => 'Produk', 'key' => 'product'])
                        @include('partials.sort-th', ['label' => 'Jumlah masuk', 'key' => 'qty_in'])
                        <th class="text-end font-semibold py-3 px-4 whitespace-nowrap">Harga modal</th>
                        @include('partials.sort-th', ['label' => 'Nilai modal', 'key' => 'total_cost'])
                        @include('partials.sort-th', ['label' => 'Sisa stok', 'key' => 'qty_remaining'])
                    </tr>
                </thead>
                <tbody>
                    @foreach ($batches as $b)
                        <tr class="border-t border-gray-100 hover:bg-gray-50/60">
                            <td class="py-3 px-4 whitespace-nowrap">{{ $b->received_at->format('d/m/Y') }}</td>
                            <td class="py-3 px-4 font-semibold">{{ $b->product->name }}</td>
                            <td class="py-3 px-4">{{ $b->product->format($b->qty_in, $b->units_per_pack) }}</td>
                            <td class="py-3 px-4 text-end whitespace-nowrap">{{ Format::rupiah($b->price_per_pack) }} / {{ $b->units_per_pack > 1 ? $b->product->pack_unit : $b->product->unit }}</td>
                            <td class="py-3 px-4 whitespace-nowrap font-semibold">{{ Format::rupiah($b->total_cost) }}</td>
                            <td class="py-3 px-4">{{ $b->product->format($b->qty_remaining, $b->units_per_pack) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 p-4 border-t border-gray-100 text-sm text-slate-500">
            <span>Menampilkan {{ $batches->firstItem() }}–{{ $batches->lastItem() }} dari {{ number_format($batches->total(), 0, ',', '.') }}</span>
            @if ($batches->hasPages())
                <div>{{ $batches->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection
