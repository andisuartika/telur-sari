@extends('layouts.app')

@section('title', 'Stok')
@section('heading', '')

@section('content')
@use('App\Support\Format')
@php
    $card = 'rounded-xl bg-white border border-gray-100 shadow-sm';
    $filtered = $search !== '' || $status !== 'available' || $productId;
    $cards = [
        ['Nilai stok', Format::rupiah($summary['value']), 'Sisa modal semua batch', 'ri-safe-2-line', 'bg-indigo-50 text-primary', ''],
        ['Produk tersedia', number_format($summary['products'], 0, ',', '.'), 'Produk yang masih ada stoknya', 'ri-box-3-line', 'bg-emerald-50 text-emerald-600', ''],
        ['Batch aktif', number_format($summary['batches'], 0, ',', '.'), 'Batch yang belum habis', 'ri-stack-line', 'bg-sky-50 text-sky-600', ''],
        ['Kerugian bulan ini', Format::rupiah($summary['losses']), 'Dari penyesuaian stok', 'ri-error-warning-line', $summary['losses'] > 0 ? 'bg-rose-50 text-rose-600' : 'bg-gray-100 text-slate-400', $summary['losses'] > 0 ? 'text-rose-600' : ''],
    ];
@endphp
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h4 class="text-2xl font-bold m-0">Stok per batch</h4>
        <p class="text-slate-500 mt-1 mb-0">Tiap pembelian atau saldo awal menjadi satu batch dengan modalnya sendiri.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('stock.card', array_filter(['product' => $productId])) }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-white border border-gray-200 text-slate-600 hover:bg-gray-50"><i class="ri-file-list-2-line"></i>Kartu stok</a>
        <a href="{{ route('stock.adjustments.index') }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-white border border-gray-200 text-slate-600 hover:bg-gray-50"><i class="ri-history-line"></i>Riwayat penyesuaian</a>
        @can('stock.adjust')
            <a href="{{ route('stock.adjustments.create') }}" data-modal-url="{{ route('stock.adjustments.create', ['return_to' => request()->getRequestUri()]) }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-scales-3-line text-lg"></i>Sesuaikan stok</a>
        @endcan
    </div>
</div>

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

{{-- Stok per produk --}}
@if ($products->isNotEmpty())
    <div class="grid 2xl:grid-cols-4 lg:grid-cols-3 sm:grid-cols-2 gap-4 mb-6">
        @foreach ($products as $p)
            @php $row = $perProduct->get($p->id); $active = (int) $productId === $p->id; @endphp
            <a href="{{ request()->fullUrlWithQuery(['product' => $active ? null : $p->id, 'page' => null]) }}"
               class="{{ $card }} p-4 flex items-center gap-3 hover:border-primary/40 {{ $active ? 'ring-2 ring-primary/30 border-primary/40' : '' }}">
                <span class="size-11 rounded-xl inline-flex items-center justify-center text-xl shrink-0 {{ $row ? 'bg-amber-50 text-amber-600' : 'bg-gray-100 text-slate-400' }}"><i class="ri-box-3-line"></i></span>
                <span class="min-w-0 flex-1">
                    <span class="block font-semibold truncate">{{ $p->name }}</span>
                    <span class="block text-sm {{ $row ? 'text-slate-700' : 'text-slate-400' }}">{{ $row ? $p->format((int) $row->qty) : 'Stok habis' }}</span>
                </span>
                @if ($row)
                    <span class="text-end text-xs text-slate-400 shrink-0">{{ Format::rupiah((int) $row->value) }}<span class="block">{{ $row->batches }} batch</span></span>
                @endif
            </a>
        @endforeach
    </div>
@endif

<div class="{{ $card }}">
    @include('partials.table-toolbar', ['placeholder' => 'Cari produk, supplier, atau nomor nota...', 'filtersView' => 'stock._filters'])

    @if ($batches->isEmpty())
        <div class="text-center text-slate-400 py-16">
            <i class="ri-inbox-line text-5xl"></i>
            <p class="mt-2 mb-0">{{ $filtered ? 'Tidak ada batch yang cocok dengan filter.' : 'Belum ada stok. Catat pembelian atau saldo awal dulu.' }}</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm [&_td]:align-middle">
                <thead>
                    <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                        @include('partials.sort-th', ['label' => 'Batch', 'key' => 'received_at', 'thClass' => 'ps-6'])
                        @include('partials.sort-th', ['label' => 'Produk', 'key' => 'product'])
                        <th class="text-end font-semibold py-3 px-4 whitespace-nowrap">Masuk</th>
                        <th class="text-end font-semibold py-3 px-4 whitespace-nowrap">Terjual</th>
                        <th class="text-end font-semibold py-3 px-4 whitespace-nowrap">Disesuaikan</th>
                        @include('partials.sort-th', ['label' => 'Sisa', 'key' => 'remaining', 'thClass' => 'w-56'])
                        @include('partials.sort-th', ['label' => 'Nilai sisa', 'key' => 'value', 'align' => 'end'])
                        <th class="text-end font-semibold py-3 pe-6 ps-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($batches as $b)
                        @php
                            $p = $b->product;
                            $pct = $b->qty_in > 0 ? min(100, round($b->qty_remaining / $b->qty_in * 100)) : 0;
                            $adjusted = (int) $b->adjusted_units;
                            $empty = $b->qty_remaining === 0;
                        @endphp
                        <tr class="border-t border-gray-100 hover:bg-gray-50/60 {{ $empty ? 'text-slate-400' : '' }}">
                            <td class="py-3.5 ps-6 pe-4 whitespace-nowrap">
                                <p class="font-semibold m-0">{{ $b->received_at->format('d/m/Y') }}</p>
                                @if ($b->purchase)
                                    <a href="{{ route('purchases.show', $b->purchase_id) }}" class="text-xs text-slate-400 hover:text-primary">{{ $b->purchase->supplier?->name ?? 'Pembelian' }}{{ $b->purchase->invoice_no ? ' · '.$b->purchase->invoice_no : '' }}</a>
                                @else
                                    <span class="text-xs rounded-full bg-gray-100 text-slate-500 px-2 py-0.5 font-semibold">Saldo awal</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <p class="font-semibold m-0">{{ $p->name }}</p>
                                <p class="text-xs text-slate-400 m-0">Modal {{ Format::rupiah($b->price_per_pack) }}/{{ $b->units_per_pack > 1 ? $p->pack_unit : $p->unit }}</p>
                            </td>
                            <td class="py-3.5 px-4 text-end whitespace-nowrap">{{ $p->format($b->qty_in, $b->units_per_pack) }}</td>
                            <td class="py-3.5 px-4 text-end whitespace-nowrap">{{ (int) $b->sold_units ? $p->format((int) $b->sold_units, $b->units_per_pack) : '-' }}</td>
                            <td class="py-3.5 px-4 text-end whitespace-nowrap {{ $adjusted < 0 ? 'text-rose-600' : ($adjusted > 0 ? 'text-emerald-600' : '') }}">
                                {{ $adjusted ? ($adjusted > 0 ? '+' : '−').$p->format(abs($adjusted), $b->units_per_pack) : '-' }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center justify-between gap-2 text-sm">
                                    <span class="font-semibold {{ $empty ? '' : 'text-slate-900' }}">{{ $empty ? 'Habis' : $p->format($b->qty_remaining, $b->units_per_pack) }}</span>
                                    <span class="text-xs text-slate-400">{{ $pct }}%</span>
                                </div>
                                <div class="mt-1.5 h-1.5 rounded-full bg-gray-100 overflow-hidden"><div class="h-full rounded-full {{ $pct > 50 ? 'bg-emerald-500' : ($pct > 20 ? 'bg-amber-500' : 'bg-rose-500') }}" style="width: {{ $pct }}%"></div></div>
                            </td>
                            <td class="py-3.5 px-4 text-end whitespace-nowrap font-semibold">{{ Format::rupiah($b->cost_remaining) }}</td>
                            <td class="py-3.5 pe-6 ps-4 text-end whitespace-nowrap">
                                <a href="{{ route('stock.card', ['batch' => $b->id, 'from' => $b->received_at->toDateString()]) }}" title="Kartu stok batch" aria-label="Kartu stok batch {{ $p->name }} {{ $b->received_at->format('d/m/Y') }}" class="inline-flex items-center rounded-lg px-2 py-1.5 text-xs font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200"><i class="ri-file-list-2-line text-sm"></i></a>
                                @can('stock.adjust')
                                    <a href="{{ route('stock.adjustments.create', ['batch_id' => $b->id]) }}" data-modal-url="{{ route('stock.adjustments.create', ['batch_id' => $b->id, 'return_to' => request()->getRequestUri()]) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-indigo-50 text-primary hover:bg-indigo-100"><i class="ri-scales-3-line"></i>Sesuaikan</a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-t border-gray-100 text-sm text-slate-500">
            <span>Menampilkan {{ $batches->firstItem() }}–{{ $batches->lastItem() }} dari {{ number_format($batches->total(), 0, ',', '.') }}</span>
            @if ($batches->hasPages())
                <div>{{ $batches->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection
