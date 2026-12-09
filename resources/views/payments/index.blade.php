@extends('layouts.app')

@section('title', 'Pembayaran')
@section('heading', '')

@section('content')
@use('App\Support\Format')
@php
    $card = 'rounded-xl bg-white border border-gray-100 shadow-sm';
    $filtered = $search !== '' || $status !== 'all' || $method !== 'all' || $from || $to;
    $cards = [
        ['Uang diterima', Format::rupiah($summary['total']), $summary['count'].' pembayaran aktif', 'ri-money-dollar-circle-line', 'bg-emerald-50 text-emerald-600', ''],
        ['Tunai', Format::rupiah($summary['cash']), 'Dari pembayaran tunai', 'ri-wallet-3-line', 'bg-amber-50 text-amber-600', ''],
        ['Transfer', Format::rupiah($summary['transfer']), 'Dari pembayaran transfer', 'ri-bank-line', 'bg-indigo-50 text-primary', ''],
        ['Piutang berjalan', Format::rupiah($summary['receivable']), 'Seluruh nota belum lunas', 'ri-hand-coin-line', 'bg-rose-50 text-rose-600', $summary['receivable'] > 0 ? 'text-rose-600' : ''],
    ];
@endphp
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h4 class="text-2xl font-bold m-0">Pembayaran</h4>
        <p class="text-slate-500 mt-1 mb-0">Uang yang diterima dari pelanggan untuk melunasi nota.</p>
    </div>
    @can('payments.create')
        <a href="{{ route('payments.create') }}" data-modal-url="{{ route('payments.create', ['return_to' => route('payments.index', absolute: false)]) }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-add-line text-lg"></i>Terima pembayaran</a>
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
    @include('partials.table-toolbar', ['placeholder' => 'Cari pelanggan atau nomor nota...', 'filtersView' => 'payments._filters'])

    @if ($payments->isEmpty())
        <div class="text-center text-slate-400 py-16">
            <i class="ri-inbox-line text-5xl"></i>
            <p class="mt-2 mb-0">{{ $filtered ? 'Tidak ada pembayaran yang cocok dengan filter.' : 'Belum ada pembayaran.' }}</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm [&_td]:align-middle">
                <thead>
                    <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                        @include('partials.sort-th', ['label' => 'Tanggal', 'key' => 'paid_at', 'thClass' => 'ps-6'])
                        @include('partials.sort-th', ['label' => 'Pelanggan', 'key' => 'customer'])
                        <th class="text-start font-semibold py-3 px-4 whitespace-nowrap">Untuk nota</th>
                        @include('partials.sort-th', ['label' => 'Jumlah', 'key' => 'amount', 'align' => 'end'])
                        @include('partials.sort-th', ['label' => 'Cara', 'key' => 'method', 'thClass' => 'ps-8'])
                        <th class="text-end font-semibold py-3 pe-6 ps-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($payments as $pay)
                        @php $voided = (bool) $pay->voided_at; @endphp
                        <tr class="border-t border-gray-100 hover:bg-gray-50/60 {{ $voided ? 'text-slate-400' : '' }}">
                            <td class="py-3.5 ps-6 pe-4 whitespace-nowrap">
                                <p class="font-semibold m-0">{{ $pay->paid_at->format('d/m/Y') }}</p>
                                @if ($pay->note)<p class="text-xs text-slate-400 m-0">{{ \Illuminate\Support\Str::limit($pay->note, 28) }}</p>@endif
                            </td>
                            <td class="py-3.5 px-4">
                                <a href="{{ route('master.customers.show', $pay->customer_id) }}" class="flex items-center gap-3 hover:text-primary">
                                    <span class="size-9 rounded-full {{ $voided ? 'bg-gray-100 text-slate-400' : 'bg-indigo-50 text-primary' }} font-bold inline-flex items-center justify-center shrink-0">{{ mb_strtoupper(mb_substr($pay->customer->name, 0, 1)) }}</span>
                                    <span class="font-semibold">{{ $pay->customer->name }}</span>
                                </a>
                            </td>
                            <td class="py-3.5 px-4 max-w-xs">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($pay->allocations as $al)
                                        <a href="{{ route('sales.show', $al->sale_id) }}" class="rounded-full bg-gray-100 text-slate-600 hover:text-primary text-xs font-semibold px-2.5 py-1" title="{{ Format::rupiah($al->amount) }}">{{ $al->sale->number }}</a>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-end whitespace-nowrap font-bold {{ $voided ? 'line-through font-semibold' : '' }}">{{ Format::rupiah($pay->amount) }}</td>
                            <td class="py-3.5 pe-4 ps-8 whitespace-nowrap">
                                @if ($voided)
                                    <span class="inline-flex items-center justify-center gap-1.5 min-w-24 text-xs font-semibold rounded-full ps-2.5 pe-3 py-1 bg-gray-100 text-slate-500"><span class="size-1.5 rounded-full bg-slate-400"></span>Dibatalkan</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-xs text-slate-500"><i class="{{ $pay->method->value === 'transfer' ? 'ri-bank-line' : 'ri-money-dollar-circle-line' }} text-sm text-slate-400"></i>{{ $pay->method->label() }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 pe-6 ps-4 text-end whitespace-nowrap">
                                <a href="{{ route('payments.receipt', $pay->id) }}" target="_blank" title="Kwitansi thermal" aria-label="Kwitansi pembayaran {{ $pay->customer->name }}" class="inline-flex items-center rounded-lg px-2 py-1.5 text-xs font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200 align-middle"><i class="ri-receipt-line text-sm"></i></a>
                                @if (! $voided)
                                    @can('payments.void')
                                        <form method="POST" action="{{ route('payments.void', $pay->id) }}" data-confirm="Batalkan pembayaran ini? Tagihan nota terkait akan dihitung ulang." data-confirm-label="Batalkan pembayaran" class="inline">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-rose-50 text-rose-600 hover:bg-rose-100"><i class="ri-close-circle-line"></i>Batalkan</button>
                                        </form>
                                    @endcan
                                @else
                                    <span class="text-xs text-slate-400" title="{{ $pay->void_reason }}">{{ \Illuminate\Support\Str::limit($pay->void_reason, 24) }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-t border-gray-100 text-sm text-slate-500">
            <span>Menampilkan {{ $payments->firstItem() }}–{{ $payments->lastItem() }} dari {{ number_format($payments->total(), 0, ',', '.') }}</span>
            @if ($payments->hasPages())
                <div>{{ $payments->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection
