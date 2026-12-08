@extends('layouts.app')

@section('title', 'Kartu stok')
@section('heading', '')

@section('content')
@php
    $card = 'rounded-xl bg-white border border-gray-100 shadow-sm';
    $f = fn (int $qty) => $product ? $product->format($qty) : number_format($qty, 0, ',', '.');
    $period = \Illuminate\Support\Carbon::parse($from)->format('d/m/Y').' – '.\Illuminate\Support\Carbon::parse($to)->format('d/m/Y');
    $cards = [
        ['Saldo awal', $f($summary['opening']), 'Per '.\Illuminate\Support\Carbon::parse($from)->format('d/m/Y'), 'ri-inbox-line', 'bg-gray-100 text-slate-500', ''],
        ['Masuk', $f($summary['in']), 'Pembelian, saldo awal, selisih lebih', 'ri-arrow-down-circle-line', 'bg-emerald-50 text-emerald-600', 'text-emerald-600'],
        ['Keluar', $f($summary['out']), 'Penjualan, rusak, busuk, selisih kurang', 'ri-arrow-up-circle-line', 'bg-rose-50 text-rose-600', 'text-rose-600'],
        ['Saldo akhir', $f($summary['closing']), 'Per '.\Illuminate\Support\Carbon::parse($to)->format('d/m/Y'), 'ri-archive-line', 'bg-indigo-50 text-primary', ''],
    ];
    $types = [
        'purchase' => ['Pembelian', 'bg-emerald-50 text-emerald-700', 'bg-emerald-500'],
        'opening' => ['Saldo awal', 'bg-gray-100 text-slate-600', 'bg-slate-400'],
        'sale' => ['Penjualan', 'bg-indigo-50 text-primary', 'bg-primary'],
        'adjustment' => ['Penyesuaian', 'bg-amber-50 text-amber-700', 'bg-amber-500'],
    ];
@endphp
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h4 class="text-2xl font-bold m-0">Kartu stok</h4>
        <p class="text-slate-500 mt-1 mb-0">
            @if ($product)
                {{ $product->name }}{{ $batch ? ' · batch masuk '.$batch->received_at->format('d/m/Y').' ('.($batch->purchase?->supplier?->name ?? 'saldo awal').')' : ' · semua batch' }} · {{ $period }}
            @else
                Riwayat masuk dan keluar barang dengan saldo berjalan.
            @endif
        </p>
    </div>
    <a href="{{ route('stock.index') }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-white border border-gray-200 text-slate-600 hover:bg-gray-50"><i class="ri-stack-line"></i>Stok per batch</a>
</div>

@if (! $product)
    <div class="{{ $card }} text-center text-slate-400 py-16">
        <i class="ri-inbox-line text-5xl"></i>
        <p class="mt-2 mb-0">Belum ada stok. Catat pembelian atau saldo awal dulu.</p>
    </div>
@else
    <div class="grid xl:grid-cols-4 sm:grid-cols-2 gap-5 mb-6">
        @foreach ($cards as [$label, $value, $hint, $icon, $tone, $valueTone])
            <div class="{{ $card }} p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-slate-500 text-sm font-medium m-0">{{ $label }}</p>
                        <h4 class="text-2xl font-bold mt-2 mb-0 truncate {{ $valueTone }}">{{ $value }}</h4>
                    </div>
                    <span class="shrink-0 size-11 rounded-xl inline-flex items-center justify-center text-2xl {{ $tone }}"><i class="{{ $icon }}"></i></span>
                </div>
                <p class="text-slate-400 text-xs mt-3 mb-0">{{ $hint }}</p>
            </div>
        @endforeach
    </div>

    <div class="{{ $card }}">
        @include('partials.table-toolbar', ['placeholder' => 'Cari pelanggan, supplier, nomor nota, atau catatan...', 'filtersView' => 'stock._card_filters'])

        <div class="overflow-x-auto">
            <table class="w-full text-sm [&_td]:align-middle">
                <thead>
                    <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                        @include('partials.sort-th', ['label' => 'Tanggal', 'key' => 'date', 'thClass' => 'ps-6'])
                        <th class="text-start font-semibold py-3 px-4">Jenis</th>
                        <th class="text-start font-semibold py-3 px-4">Keterangan</th>
                        @unless ($batch)<th class="text-start font-semibold py-3 px-4 whitespace-nowrap">Batch</th>@endunless
                        <th class="text-end font-semibold py-3 px-4">Masuk</th>
                        <th class="text-end font-semibold py-3 px-4">Keluar</th>
                        <th class="text-end font-semibold py-3 pe-6 ps-4">Saldo</th>
                    </tr>
                </thead>
                <tbody>
                    @if ($dir === 'asc' && $entries->onFirstPage())
                        <tr class="border-t border-gray-100 bg-gray-50/50 text-slate-500">
                            <td class="py-3 ps-6 pe-4 whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($from)->format('d/m/Y') }}</td>
                            <td class="py-3 px-4" colspan="{{ $batch ? 4 : 5 }}"><em>Saldo awal periode</em></td>
                            <td class="py-3 pe-6 ps-4 text-end font-semibold whitespace-nowrap">{{ $f($summary['opening']) }}</td>
                        </tr>
                    @endif
                    @forelse ($entries as $r)
                        @php [$tLabel, $tTone, $tDot] = $types[$r['type']]; $b = $r['batch']; @endphp
                        <tr class="border-t border-gray-100 hover:bg-gray-50/60">
                            <td class="py-3.5 ps-6 pe-4 whitespace-nowrap font-semibold">{{ \Illuminate\Support\Carbon::parse($r['date'])->format('d/m/Y') }}</td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold rounded-full ps-2.5 pe-3 py-1 {{ $tTone }}"><span class="size-1.5 rounded-full {{ $tDot }}"></span>{{ $tLabel }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <p class="m-0">{{ $r['label'] }}</p>
                                @if ($r['detail'])
                                    @if ($r['url'])
                                        <a href="{{ $r['url'] }}" class="text-xs font-semibold text-primary hover:underline">{{ $r['detail'] }}</a>
                                    @else
                                        <p class="text-xs text-slate-400 m-0">{{ $r['detail'] }}</p>
                                    @endif
                                @elseif ($r['url'])
                                    <a href="{{ $r['url'] }}" class="text-xs font-semibold text-primary hover:underline">Lihat</a>
                                @endif
                            </td>
                            @unless ($batch)
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <a href="{{ request()->fullUrlWithQuery(['batch' => $b->id, 'page' => null]) }}" class="text-xs text-slate-500 hover:text-primary" title="Kartu stok batch ini">Masuk {{ $b->received_at->format('d/m/y') }}</a>
                                </td>
                            @endunless
                            <td class="py-3.5 px-4 text-end whitespace-nowrap {{ $r['in'] ? 'font-semibold text-emerald-600' : 'text-slate-300' }}">{{ $r['in'] ? '+'.$product->format($r['in'], $b->units_per_pack) : '-' }}</td>
                            <td class="py-3.5 px-4 text-end whitespace-nowrap {{ $r['out'] ? 'font-semibold text-rose-600' : 'text-slate-300' }}">{{ $r['out'] ? '−'.$product->format($r['out'], $b->units_per_pack) : '-' }}</td>
                            <td class="py-3.5 pe-6 ps-4 text-end whitespace-nowrap font-bold">{{ $f($r['balance']) }}</td>
                        </tr>
                    @empty
                        <tr class="border-t border-gray-100">
                            <td colspan="{{ $batch ? 6 : 7 }}" class="text-center text-slate-400 py-12">
                                <i class="ri-inbox-line text-4xl"></i>
                                <p class="mt-2 mb-0">Tidak ada gerak stok di periode atau filter ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($entries->total() > 0)
            <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-t border-gray-100 text-sm text-slate-500">
                <span>Menampilkan {{ $entries->firstItem() }}–{{ $entries->lastItem() }} dari {{ number_format($entries->total(), 0, ',', '.') }}</span>
                @if ($entries->hasPages())
                    <div>{{ $entries->links() }}</div>
                @endif
            </div>
        @endif
    </div>
@endif
@endsection
