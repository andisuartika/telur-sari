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

@php
    $card = 'rounded-xl bg-white border border-gray-100 shadow-sm';
    $filtered = $search !== '' || $status !== 'all' || $payment !== 'all' || $from || $to;
    $cards = [
        ['Jumlah nota'.($status === 'voided' ? ' aktif' : ''), number_format($summary['count'], 0, ',', '.'), 'Tidak termasuk yang dibatalkan', 'ri-file-list-3-line', 'bg-indigo-50 text-primary', ''],
        ['Total belanja', Format::rupiah($summary['total']), 'Nilai semua nota aktif', 'ri-money-dollar-circle-line', 'bg-emerald-50 text-emerald-600', ''],
        ['Hutang ke supplier', Format::rupiah($summary['debt']), $summary['debt'] > 0 ? 'Pembelian kredit yang belum lunas' : 'Tidak ada hutang', 'ri-hand-coin-line', $summary['debt'] > 0 ? 'bg-rose-50 text-rose-600' : 'bg-sky-50 text-sky-600', $summary['debt'] > 0 ? 'text-rose-600' : ''],
    ];
@endphp

<div class="grid sm:grid-cols-3 gap-5 mb-6">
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
    @include('partials.table-toolbar', ['placeholder' => 'Cari nomor nota atau supplier...', 'filtersView' => 'purchases._filters'])

    @if ($purchases->isEmpty())
        <div class="text-center text-slate-400 py-16">
            <i class="ri-inbox-line text-5xl"></i>
            <p class="mt-2 mb-0">{{ $filtered ? 'Tidak ada pembelian yang cocok dengan filter.' : 'Belum ada pembelian.' }}</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm [&_td]:align-middle">
                <thead>
                    <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                        @include('partials.sort-th', ['label' => 'Tanggal / nota', 'key' => 'purchased_at', 'thClass' => 'ps-6'])
                        @include('partials.sort-th', ['label' => 'Supplier', 'key' => 'supplier'])
                        <th class="text-start font-semibold py-3 px-4 whitespace-nowrap">Barang</th>
                        @include('partials.sort-th', ['label' => 'Total', 'key' => 'total', 'align' => 'end', 'thClass' => 'w-40'])
                        @include('partials.sort-th', ['label' => 'Pembayaran', 'key' => 'status', 'thClass' => 'w-60 ps-8'])
                        <th class="text-end font-semibold py-3 pe-6 ps-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($purchases as $p)
                        @php
                            $voided = (bool) $p->voided_at;
                            $first = $p->batches->first();
                            $more = $p->batches->count() - 1;
                            $all = $p->batches->map(fn ($b) => $b->product->name.' '.$b->product->format($b->qty_in, $b->units_per_pack))->implode(', ');
                            $overdue = $p->paymentStatus() === 'overdue';
                        @endphp
                        <tr class="border-t border-gray-100 hover:bg-gray-50/60 {{ $voided ? 'text-slate-400' : '' }}">
                            <td class="py-3.5 ps-6 pe-4 whitespace-nowrap">
                                <a href="{{ route('purchases.show', $p->id) }}" class="font-semibold hover:text-primary">{{ $p->purchased_at->format('d/m/Y') }}</a>
                                <p class="text-xs text-slate-400 m-0">{{ $p->invoice_no ? '#'.$p->invoice_no : 'Tanpa nomor nota' }}</p>
                            </td>
                            <td class="py-3.5 px-4">
                                <a href="{{ route('master.suppliers.show', $p->supplier_id) }}" class="flex items-center gap-3 hover:text-primary">
                                    <span class="size-9 rounded-full {{ $voided ? 'bg-gray-100 text-slate-400' : 'bg-indigo-50 text-primary' }} font-bold inline-flex items-center justify-center shrink-0">{{ mb_strtoupper(mb_substr($p->supplier->name, 0, 1)) }}</span>
                                    <span class="font-semibold">{{ $p->supplier->name }}</span>
                                </a>
                            </td>
                            <td class="py-3.5 px-4 max-w-xs" title="{{ $all }}">
                                @if ($first)
                                    <p class="m-0 truncate">{{ $first->product->name }}</p>
                                    <p class="text-xs text-slate-400 m-0">{{ $first->product->format($first->qty_in, $first->units_per_pack) }}@if ($more > 0) <span class="ms-1 rounded-full bg-gray-100 text-slate-500 px-2 py-0.5 font-semibold">+{{ $more }} lainnya</span>@endif</p>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-end whitespace-nowrap font-bold {{ $voided ? 'line-through font-semibold' : '' }}">{{ Format::rupiah($p->total) }}</td>
                            <td class="py-3.5 pe-4 ps-8 whitespace-nowrap">
                                @include('purchases._pay_badge', ['__p' => $p])
<div class="mt-1.5">@include('purchases._pay_method', ['__p' => $p])</div>
                            </td>
                            <td class="py-3.5 pe-6 ps-4 text-end whitespace-nowrap">
                                <a href="{{ route('purchases.show', $p->id) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-indigo-50 text-primary hover:bg-indigo-100"><i class="ri-eye-line"></i>Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-t border-gray-100 text-sm text-slate-500">
            <span>Menampilkan {{ $purchases->firstItem() }}–{{ $purchases->lastItem() }} dari {{ number_format($purchases->total(), 0, ',', '.') }}</span>
            @if ($purchases->hasPages())
                <div>{{ $purchases->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection
