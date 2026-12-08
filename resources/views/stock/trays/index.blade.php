@extends('layouts.app')

@section('title', 'Krat')
@section('heading', '')

@section('content')
@php
    $card = 'rounded-xl bg-white border border-gray-100 shadow-sm';
    $n = fn ($v) => number_format((int) $v, 0, ',', '.');
    $cards = [
        ['Krat kertas di pelanggan', $n($summary['paper']), 'Dipinjamkan, belum kembali', 'ri-inbox-archive-line', 'bg-amber-50 text-amber-600'],
        ['Krat plastik di pelanggan', $n($summary['plastic']), 'Ditukar saat pengantaran', 'ri-inbox-archive-line', 'bg-sky-50 text-sky-600'],
        ['Pelanggan memegang krat', $n($summary['holders']), 'Perlu ditagih kembali kratnya', 'ri-group-line', 'bg-indigo-50 text-primary'],
        ['Catatan bulan ini', $n($summary['month']), 'Krat keluar/kembali', 'ri-arrow-left-right-line', 'bg-emerald-50 text-emerald-600'],
    ];
    $tabUrl = fn ($t) => route('trays.index', $t === 'saldo' ? [] : ['tab' => $t]);
@endphp
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h4 class="text-2xl font-bold m-0">Krat</h4>
        <p class="text-slate-500 mt-1 mb-0">Krat kertas dipinjamkan, krat plastik ditukar. Saldo dihitung dari nota penjualan dan catatan manual.</p>
    </div>
    @can('stock.trays')
        <a href="{{ route('trays.create') }}" data-modal-url="{{ route('trays.create', ['return_to' => request()->getRequestUri()]) }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-add-line text-lg"></i>Catat krat</a>
    @endcan
</div>

<div class="grid xl:grid-cols-4 sm:grid-cols-2 gap-5 mb-6">
    @foreach ($cards as [$label, $value, $hint, $icon, $tone])
        <div class="{{ $card }} p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-slate-500 text-sm font-medium m-0">{{ $label }}</p>
                    <h4 class="text-2xl font-bold mt-2 mb-0 truncate">{{ $value }}</h4>
                </div>
                <span class="shrink-0 size-11 rounded-xl inline-flex items-center justify-center text-2xl {{ $tone }}"><i class="{{ $icon }}"></i></span>
            </div>
            <p class="text-slate-400 text-xs mt-3 mb-0">{{ $hint }}</p>
        </div>
    @endforeach
</div>

<div class="{{ $card }}">
    <div class="flex gap-1 px-4 pt-3 border-b border-gray-100 text-sm font-semibold">
        @foreach (['saldo' => ['Saldo per pelanggan', 'ri-user-line'], 'riwayat' => ['Riwayat keluar/kembali', 'ri-history-line']] as $key => [$label, $icon])
            <a href="{{ $tabUrl($key) }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 -mb-px border-b-2 {{ $tab === $key ? 'border-primary text-primary' : 'border-transparent text-slate-500 hover:text-slate-700' }}"><i class="{{ $icon }}"></i>{{ $label }}</a>
        @endforeach
    </div>

    @if ($tab === 'saldo')
        @include('partials.table-toolbar', ['placeholder' => 'Cari pelanggan...', 'filtersView' => 'stock.trays._filters_saldo'])

        @if ($customers->isEmpty())
            <div class="text-center text-slate-400 py-16">
                <i class="ri-inbox-line text-5xl"></i>
                <p class="mt-2 mb-0">{{ $search !== '' ? 'Tidak ada pelanggan yang cocok.' : ($show === 'holding' ? 'Tidak ada krat yang sedang di pelanggan.' : 'Belum ada pelanggan.') }}</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm [&_td]:align-middle">
                    <thead>
                        <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                            @include('partials.sort-th', ['label' => 'Pelanggan', 'key' => 'name', 'thClass' => 'ps-6'])
                            @include('partials.sort-th', ['label' => 'Krat kertas', 'key' => 'paper', 'align' => 'end'])
                            @include('partials.sort-th', ['label' => 'Krat plastik', 'key' => 'plastic', 'align' => 'end'])
                            @include('partials.sort-th', ['label' => 'Gerak terakhir', 'key' => 'last'])
                            <th class="text-end font-semibold py-3 pe-6 ps-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($customers as $c)
                            <tr class="border-t border-gray-100 hover:bg-gray-50/60">
                                <td class="py-3.5 ps-6 pe-4">
                                    <a href="{{ route('master.customers.show', $c->id) }}" class="flex items-center gap-3 hover:text-primary">
                                        <span class="size-9 rounded-full bg-indigo-50 text-primary font-bold inline-flex items-center justify-center shrink-0">{{ mb_strtoupper(mb_substr($c->name, 0, 1)) }}</span>
                                        <span class="font-semibold">{{ $c->name }}</span>
                                    </a>
                                </td>
                                @foreach (['paper_trays' => 'bg-amber-50 text-amber-700', 'plastic_trays' => 'bg-sky-50 text-sky-700'] as $col => $tone)
                                    <td class="py-3.5 px-4 text-end">
                                        @if ((int) $c->$col !== 0)
                                            <span class="inline-flex min-w-10 justify-center rounded-full px-2.5 py-1 text-xs font-bold {{ (int) $c->$col < 0 ? 'bg-rose-50 text-rose-700' : $tone }}">{{ $n($c->$col) }}</span>
                                        @else
                                            <span class="text-slate-300">0</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="py-3.5 px-4 whitespace-nowrap text-slate-500">{{ $c->last_moved_at ? \Illuminate\Support\Carbon::parse($c->last_moved_at)->format('d/m/Y') : '-' }}</td>
                                <td class="py-3.5 pe-6 ps-4 text-end whitespace-nowrap">
                                    <a href="{{ route('trays.index', ['tab' => 'riwayat', 'q' => $c->name]) }}" title="Riwayat" aria-label="Riwayat krat {{ $c->name }}" class="inline-flex items-center rounded-lg px-2 py-1.5 text-xs font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200"><i class="ri-history-line text-sm"></i></a>
                                    @can('stock.trays')
                                        <a href="{{ route('trays.create', ['customer_id' => $c->id]) }}" data-modal-url="{{ route('trays.create', ['customer_id' => $c->id, 'return_to' => request()->getRequestUri()]) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-indigo-50 text-primary hover:bg-indigo-100"><i class="ri-arrow-left-right-line"></i>Catat</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('stock.trays._pager', ['page' => $customers])
        @endif
    @else
        @include('partials.table-toolbar', ['placeholder' => 'Cari pelanggan, nomor nota, atau catatan...', 'filtersView' => 'stock.trays._filters_riwayat'])

        @if ($movements->isEmpty())
            <div class="text-center text-slate-400 py-16">
                <i class="ri-inbox-line text-5xl"></i>
                <p class="mt-2 mb-0">Belum ada catatan krat yang cocok.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm [&_td]:align-middle">
                    <thead>
                        <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                            @include('partials.sort-th', ['label' => 'Tanggal', 'key' => 'moved_at', 'thClass' => 'ps-6'])
                            @include('partials.sort-th', ['label' => 'Pelanggan', 'key' => 'customer'])
                            <th class="text-start font-semibold py-3 px-4">Jenis</th>
                            <th class="text-end font-semibold py-3 px-4">Keluar</th>
                            <th class="text-end font-semibold py-3 px-4">Kembali</th>
                            <th class="text-start font-semibold py-3 pe-6 ps-4">Sumber</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($movements as $m)
                            @php $paper = $m->tray_type === \App\Enums\TrayType::Paper; @endphp
                            <tr class="border-t border-gray-100 hover:bg-gray-50/60">
                                <td class="py-3.5 ps-6 pe-4 whitespace-nowrap font-semibold">{{ $m->moved_at->format('d/m/Y') }}</td>
                                <td class="py-3.5 px-4"><a href="{{ route('master.customers.show', $m->customer_id) }}" class="font-semibold hover:text-primary">{{ $m->customer->name }}</a></td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold rounded-full ps-2.5 pe-3 py-1 {{ $paper ? 'bg-amber-50 text-amber-700' : 'bg-sky-50 text-sky-700' }}"><span class="size-1.5 rounded-full {{ $paper ? 'bg-amber-500' : 'bg-sky-500' }}"></span>{{ $paper ? 'Kertas' : 'Plastik' }}</span>
                                </td>
                                <td class="py-3.5 px-4 text-end whitespace-nowrap">@if ($m->qty_out)<span class="font-semibold text-rose-600"><i class="ri-arrow-right-up-line"></i>{{ $n($m->qty_out) }}</span>@else<span class="text-slate-300">-</span>@endif</td>
                                <td class="py-3.5 px-4 text-end whitespace-nowrap">@if ($m->qty_in)<span class="font-semibold text-emerald-600"><i class="ri-arrow-left-down-line"></i>{{ $n($m->qty_in) }}</span>@else<span class="text-slate-300">-</span>@endif</td>
                                <td class="py-3.5 pe-6 ps-4">
                                    @if ($m->sale)
                                        <a href="{{ route('sales.show', $m->sale_id) }}" class="inline-flex items-center gap-1 font-semibold text-primary hover:underline"><i class="ri-file-list-3-line"></i>{{ $m->sale->number }}</a>
                                    @else
                                        <span class="text-slate-500">{{ $m->note ?: 'Dicatat manual' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('stock.trays._pager', ['page' => $movements])
        @endif
    @endif
</div>
@endsection
