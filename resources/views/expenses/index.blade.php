@extends('layouts.app')

@section('title', 'Pengeluaran')
@section('heading', '')

@section('content')
@use('App\Support\Format')
@php
    $card = 'rounded-xl bg-white border border-gray-100 shadow-sm';
    $filtered = $search !== '' || $category !== '' || $status !== 'active' || $from || $to;
    $cards = [
        ['Total pengeluaran', Format::rupiah($summary['total']), $filtered ? 'Sesuai filter, tanpa yang dibatalkan' : 'Semua pengeluaran aktif', 'ri-wallet-3-line', 'bg-rose-50 text-rose-600', ''],
        ['Jumlah catatan', number_format($summary['count'], 0, ',', '.'), 'Tidak termasuk yang dibatalkan', 'ri-file-list-3-line', 'bg-indigo-50 text-primary', ''],
        ['Kategori terbesar', $summary['top']['category'] ?? '-', $summary['top'] ? Format::rupiah($summary['top']['amount']) : 'Belum ada pengeluaran', 'ri-pie-chart-2-line', 'bg-amber-50 text-amber-600', ''],
        ['Bulan ini', Format::rupiah($summary['month']), 'Sejak '.today()->startOfMonth()->format('d/m/Y'), 'ri-calendar-line', 'bg-sky-50 text-sky-600', ''],
    ];
@endphp
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h4 class="text-2xl font-bold m-0">Pengeluaran</h4>
        <p class="text-slate-500 mt-1 mb-0">Biaya operasional di luar pembelian barang. Mengurangi laba bersih dan arus kas.</p>
    </div>
    @can('expenses.manage')
        <a href="{{ route('expenses.create') }}" data-modal-url="{{ route('expenses.create') }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-add-line text-lg"></i>Catat pengeluaran</a>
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
    @include('partials.table-toolbar', ['placeholder' => 'Cari kategori atau keterangan...', 'filtersView' => 'expenses._filters'])

    @if ($expenses->isEmpty())
        <div class="text-center text-slate-400 py-16">
            <i class="ri-inbox-line text-5xl"></i>
            <p class="mt-2 mb-0">{{ $filtered ? 'Tidak ada pengeluaran yang cocok dengan filter.' : 'Belum ada pengeluaran.' }}</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm [&_td]:align-middle">
                <thead>
                    <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                        @include('partials.sort-th', ['label' => 'Tanggal', 'key' => 'spent_at', 'thClass' => 'ps-6'])
                        @include('partials.sort-th', ['label' => 'Kategori', 'key' => 'category'])
                        <th class="text-start font-semibold py-3 px-4">Keterangan</th>
                        <th class="text-start font-semibold py-3 px-4">Cara bayar</th>
                        @include('partials.sort-th', ['label' => 'Jumlah', 'key' => 'amount', 'align' => 'end'])
                        <th class="text-end font-semibold py-3 pe-6 ps-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($expenses as $e)
                        @php $voided = $e->voided_at !== null; @endphp
                        <tr class="border-t border-gray-100 hover:bg-gray-50/60 {{ $voided ? 'text-slate-400' : '' }}">
                            <td class="py-3.5 ps-6 pe-4 whitespace-nowrap">
                                <p class="font-semibold m-0">{{ $e->spent_at->format('d/m/Y') }}</p>
                                @if ($voided)
                                    <span class="inline-flex items-center gap-1.5 mt-1 text-xs font-semibold rounded-full ps-2 pe-2.5 py-0.5 bg-gray-100 text-slate-500" title="{{ $e->void_reason }}"><span class="size-1.5 rounded-full bg-slate-400"></span>Dibatalkan</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <a href="{{ request()->fullUrlWithQuery(['category' => $e->category, 'page' => null]) }}" class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold {{ $voided ? 'text-slate-400' : 'text-slate-600' }} hover:bg-gray-200">{{ $e->category }}</a>
                            </td>
                            <td class="py-3.5 px-4 max-w-sm">
                                <p class="m-0 truncate" title="{{ $e->note }}">{{ $e->note ?: '-' }}</p>
                                @if ($voided && $e->void_reason)<p class="text-xs m-0">Alasan batal: {{ $e->void_reason }}</p>@endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5"><i class="{{ $e->method === \App\Enums\PaymentMethod::Cash ? 'ri-money-dollar-box-line' : 'ri-bank-line' }} text-slate-400"></i>{{ $e->method->label() }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-end whitespace-nowrap font-bold {{ $voided ? 'line-through font-semibold' : '' }}">{{ Format::rupiah($e->amount) }}</td>
                            <td class="py-3.5 pe-6 ps-4 text-end whitespace-nowrap">
                                @can('expenses.manage')
                                    @unless ($voided)
                                        <a href="{{ route('expenses.edit', $e->id) }}" data-modal-url="{{ route('expenses.edit', $e->id) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-indigo-50 text-primary hover:bg-indigo-100"><i class="ri-edit-line"></i>Ubah</a>
                                        <form method="POST" action="{{ route('expenses.void', $e->id) }}" data-confirm="Batalkan pengeluaran {{ $e->category }} {{ Format::rupiah($e->amount) }}? Catatannya tetap ada, tetapi tidak dihitung di laporan." data-confirm-label="Batalkan pengeluaran" class="inline">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-rose-50 text-rose-600 hover:bg-rose-100"><i class="ri-close-circle-line"></i>Batalkan</button>
                                        </form>
                                    @endunless
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-t border-gray-100 text-sm text-slate-500">
            <span>Menampilkan {{ $expenses->firstItem() }}–{{ $expenses->lastItem() }} dari {{ number_format($expenses->total(), 0, ',', '.') }}</span>
            @if ($expenses->hasPages())
                <div>{{ $expenses->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection
