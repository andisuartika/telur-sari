@extends('layouts.app')

@section('title', 'Penyesuaian stok')
@section('heading', '')

@section('content')
@use('App\Support\Format')
@use('App\Enums\AdjustmentReason')
@php
    $card = 'rounded-xl bg-white border border-gray-100 shadow-sm';
    $filtered = $search !== '' || $reason !== 'all' || $from || $to;
    $cards = [
        ['Jumlah catatan', number_format($summary['count'], 0, ',', '.'), $filtered ? 'Sesuai filter' : 'Semua penyesuaian', 'ri-file-list-3-line', 'bg-indigo-50 text-primary', ''],
        ['Nilai kerugian', Format::rupiah($summary['loss']), 'Masuk laporan laba sebagai kerugian', 'ri-error-warning-line', $summary['loss'] > 0 ? 'bg-rose-50 text-rose-600' : 'bg-gray-100 text-slate-400', $summary['loss'] > 0 ? 'text-rose-600' : ''],
        ['Retak / pecah', number_format($summary['cracked'], 0, ',', '.').' kali', 'Dicatat sebagai retak/pecah', 'ri-contrast-drop-2-line', 'bg-amber-50 text-amber-600', ''],
        ['Busuk', number_format($summary['rotten'], 0, ',', '.').' kali', 'Dicatat sebagai busuk', 'ri-delete-bin-6-line', 'bg-gray-100 text-slate-500', ''],
    ];
    $tones = [
        'cracked' => ['bg-amber-50 text-amber-700', 'bg-amber-500'],
        'rotten' => ['bg-rose-50 text-rose-700', 'bg-rose-500'],
        'opname' => ['bg-sky-50 text-sky-700', 'bg-sky-500'],
    ];
@endphp
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h4 class="text-2xl font-bold m-0">Penyesuaian stok</h4>
        <p class="text-slate-500 mt-1 mb-0">Telur retak, busuk, dan selisih hitung fisik. Mengubah stok batch dan masuk laporan laba.</p>
    </div>
    @can('stock.adjust')
        <a href="{{ route('stock.adjustments.create') }}" data-modal-url="{{ route('stock.adjustments.create') }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-add-line text-lg"></i>Catat penyesuaian</a>
    @endcan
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

<div class="{{ $card }}">
    @include('partials.table-toolbar', ['placeholder' => 'Cari produk atau catatan...', 'filtersView' => 'stock.adjustments._filters'])

    @if ($adjustments->isEmpty())
        <div class="text-center text-slate-400 py-16">
            <i class="ri-inbox-line text-5xl"></i>
            <p class="mt-2 mb-0">{{ $filtered ? 'Tidak ada penyesuaian yang cocok dengan filter.' : 'Belum ada penyesuaian stok.' }}</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm [&_td]:align-middle">
                <thead>
                    <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                        @include('partials.sort-th', ['label' => 'Tanggal', 'key' => 'adjusted_at', 'thClass' => 'ps-6'])
                        @include('partials.sort-th', ['label' => 'Produk (batch)', 'key' => 'product'])
                        <th class="text-start font-semibold py-3 px-4">Alasan</th>
                        <th class="text-end font-semibold py-3 px-4">Jumlah</th>
                        @include('partials.sort-th', ['label' => 'Nilai', 'key' => 'cost', 'align' => 'end'])
                        <th class="text-start font-semibold py-3 pe-6 ps-4">Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($adjustments as $a)
                        @php
                            $b = $a->batch;
                            $p = $b->product;
                            [$tone, $dot] = $tones[$a->reason->value];
                        @endphp
                        <tr class="border-t border-gray-100 hover:bg-gray-50/60">
                            <td class="py-3.5 ps-6 pe-4 whitespace-nowrap">
                                <p class="font-semibold m-0">{{ $a->adjusted_at->format('d/m/Y') }}</p>
                                <p class="text-xs text-slate-400 m-0">{{ $a->created_at->format('H:i') }}</p>
                            </td>
                            <td class="py-3.5 px-4">
                                <p class="font-semibold m-0">{{ $p->name }}</p>
                                <p class="text-xs text-slate-400 m-0">Masuk {{ $b->received_at->format('d/m/Y') }} · {{ $b->purchase?->supplier?->name ?? 'Saldo awal' }}</p>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold rounded-full ps-2.5 pe-3 py-1 {{ $tone }}"><span class="size-1.5 rounded-full {{ $dot }}"></span>{{ $a->reason->label() }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-end whitespace-nowrap font-semibold {{ $a->qty < 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ $a->qty < 0 ? '−' : '+' }}{{ $p->format(abs($a->qty), $b->units_per_pack) }}</td>
                            <td class="py-3.5 px-4 text-end whitespace-nowrap {{ $a->cost < 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ $a->cost < 0 ? '−' : '+' }}{{ Format::rupiah(abs($a->cost)) }}</td>
                            <td class="py-3.5 pe-6 ps-4 text-slate-500 max-w-xs truncate" title="{{ $a->note }}">{{ $a->note ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-t border-gray-100 text-sm text-slate-500">
            <span>Menampilkan {{ $adjustments->firstItem() }}–{{ $adjustments->lastItem() }} dari {{ number_format($adjustments->total(), 0, ',', '.') }}</span>
            @if ($adjustments->hasPages())
                <div>{{ $adjustments->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection
