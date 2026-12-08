@extends('layouts.app')

@section('title', 'Penjualan')
@section('heading', '')

@section('content')
@use('App\Support\Format')
@php
    $card = 'rounded-xl bg-white border border-gray-100 shadow-sm';
    $filtered = $search !== '' || $status !== 'all' || $from || $to;
    $cards = [
        ['Jumlah nota', number_format($summary['count'], 0, ',', '.'), 'Tidak termasuk yang dibatalkan', 'ri-file-list-3-line', 'bg-indigo-50 text-primary', ''],
        ['Omzet', Format::rupiah($summary['revenue']), 'Nilai semua nota aktif', 'ri-line-chart-line', 'bg-emerald-50 text-emerald-600', ''],
        ['Piutang', Format::rupiah($summary['receivable']), $summary['receivable'] > 0 ? 'Nota yang belum lunas' : 'Tidak ada tagihan', 'ri-hand-coin-line', 'bg-sky-50 text-sky-600', ''],
        ['Lewat tempo', number_format($summary['overdue'], 0, ',', '.').' nota', $summary['overdue'] > 0 ? 'Perlu segera ditagih' : 'Tidak ada yang telat', 'ri-alarm-warning-line', $summary['overdue'] > 0 ? 'bg-rose-50 text-rose-600' : 'bg-gray-100 text-slate-400', $summary['overdue'] > 0 ? 'text-rose-600' : ''],
    ];
@endphp
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h4 class="text-2xl font-bold m-0">Penjualan</h4>
        <p class="text-slate-500 mt-1 mb-0">Nota penjualan ke pelanggan. Tiap baris mengambil stok dari satu batch.</p>
    </div>
    @can('sales.create')
        <a href="{{ route('sales.create') }}" data-modal-url="{{ route('sales.create') }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-add-line text-lg"></i>Buat penjualan</a>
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
    @include('partials.table-toolbar', ['placeholder' => 'Cari nomor nota atau pelanggan...', 'filtersView' => 'sales._filters'])

    @if ($sales->isEmpty())
        <div class="text-center text-slate-400 py-16">
            <i class="ri-inbox-line text-5xl"></i>
            <p class="mt-2 mb-0">{{ $filtered ? 'Tidak ada nota yang cocok dengan filter.' : 'Belum ada penjualan.' }}</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm [&_td]:align-middle">
                <thead>
                    <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                        @include('partials.sort-th', ['label' => 'Nota', 'key' => 'sold_at', 'thClass' => 'ps-6'])
                        @include('partials.sort-th', ['label' => 'Pelanggan', 'key' => 'customer'])
                        <th class="text-start font-semibold py-3 px-4 whitespace-nowrap">Barang</th>
                        @include('partials.sort-th', ['label' => 'Total', 'key' => 'total', 'align' => 'end', 'thClass' => 'w-40'])
                        @include('partials.sort-th', ['label' => 'Status', 'key' => 'status', 'thClass' => 'w-60 ps-8'])
                        <th class="text-end font-semibold py-3 pe-6 ps-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sales as $s)
                        @php
                            $voided = $s->status === \App\Enums\SaleStatus::Void;
                            $first = $s->items->first();
                            $more = $s->items->count() - 1;
                            $all = $s->items->map(fn ($i) => $i->product->name.' '.$i->product->format($i->total_units, $i->units_per_pack))->implode(', ');
                            $overdue = $s->paymentStatus() === 'overdue';
                        @endphp
                        <tr class="border-t border-gray-100 hover:bg-gray-50/60 {{ $voided ? 'text-slate-400' : '' }}">
                            <td class="py-3.5 ps-6 pe-4 whitespace-nowrap">
                                <a href="{{ route('sales.show', $s->id) }}" class="font-semibold hover:text-primary">{{ $s->number }}</a>
                                <p class="text-xs text-slate-400 m-0">{{ $s->sold_at->format('d/m/Y') }}</p>
                            </td>
                            <td class="py-3.5 px-4">
                                <a href="{{ route('master.customers.show', $s->customer_id) }}" class="flex items-center gap-3 hover:text-primary">
                                    <span class="size-9 rounded-full {{ $voided ? 'bg-gray-100 text-slate-400' : 'bg-indigo-50 text-primary' }} font-bold inline-flex items-center justify-center shrink-0">{{ mb_strtoupper(mb_substr($s->customer->name, 0, 1)) }}</span>
                                    <span class="font-semibold">{{ $s->customer->name }}</span>
                                </a>
                            </td>
                            <td class="py-3.5 px-4 max-w-xs" title="{{ $all }}">
                                @if ($first)
                                    <p class="m-0 truncate">{{ $first->product->name }}</p>
                                    <p class="text-xs text-slate-400 m-0">{{ $first->product->format($first->total_units, $first->units_per_pack) }}@if ($more > 0) <span class="ms-1 rounded-full bg-gray-100 text-slate-500 px-2 py-0.5 font-semibold">+{{ $more }} lainnya</span>@endif</p>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-end whitespace-nowrap font-bold {{ $voided ? 'line-through font-semibold' : '' }}">{{ Format::rupiah($s->total) }}</td>
                            <td class="py-3.5 pe-4 ps-8 whitespace-nowrap">
                                @include('sales._badge', ['__s' => $s])
                                <p class="text-xs m-0 mt-1.5 {{ $overdue ? 'text-rose-600 font-semibold' : 'text-slate-400' }}">
                                    @if ($voided) Stok dikembalikan
                                    @elseif ($s->remaining() > 0) sisa {{ Format::rupiah($s->remaining()) }} · tempo {{ $s->due_at?->format('d/m') }}
                                    @else Dibayar {{ Format::rupiah($s->paid_amount) }}
                                    @endif
                                </p>
                            </td>
                            <td class="py-3.5 pe-6 ps-4 text-end whitespace-nowrap">
                                <a href="{{ route('sales.invoice', $s->id) }}" target="_blank" title="Invoice" aria-label="Invoice {{ $s->number }}" class="inline-flex items-center rounded-lg px-2 py-1.5 text-xs font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200"><i class="ri-printer-line text-sm"></i></a>
                                <a href="{{ route('sales.receipt', $s->id) }}" target="_blank" title="Struk thermal" aria-label="Struk {{ $s->number }}" class="inline-flex items-center rounded-lg px-2 py-1.5 text-xs font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200"><i class="ri-receipt-line text-sm"></i></a>
                                <a href="{{ route('sales.show', $s->id) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-indigo-50 text-primary hover:bg-indigo-100"><i class="ri-eye-line"></i>Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-t border-gray-100 text-sm text-slate-500">
            <span>Menampilkan {{ $sales->firstItem() }}–{{ $sales->lastItem() }} dari {{ number_format($sales->total(), 0, ',', '.') }}</span>
            @if ($sales->hasPages())
                <div>{{ $sales->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection
