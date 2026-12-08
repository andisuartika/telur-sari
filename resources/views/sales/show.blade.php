@extends('layouts.app')

@section('title', 'Nota '.$sale->number)
@section('heading', '')

@section('content')
@use('App\Support\Format')
@php
    $card = 'rounded-xl bg-white border border-gray-100 shadow-sm';
    $voided = $sale->status === \App\Enums\SaleStatus::Void;
    $customer = $sale->customer;
    $payStatus = $sale->paymentStatus();
    $hasPayments = $sale->paid_amount > 0;
    $margin = $sale->total > 0 ? round($profit / $sale->total * 100, 1) : 0;
    $paidPct = $sale->total > 0 ? min(100, round($sale->paid_amount / $sale->total * 100)) : 0;
    $activeAllocations = $sale->allocations->filter(fn ($a) => $a->payment && ! $a->payment->voided_at);

    $stats = [
        ['Total nota', Format::rupiah($sale->total), $sale->items->count().' baris barang', 'ri-money-dollar-circle-line', 'bg-indigo-50 text-primary', $voided ? 'line-through text-slate-400' : ''],
        ['Dibayar', Format::rupiah($sale->paid_amount), $paidPct.'% dari total', 'ri-checkbox-circle-line', 'bg-emerald-50 text-emerald-600', ''],
        ['Sisa tagihan', Format::rupiah($sale->remaining()), $sale->remaining() > 0 ? 'Jatuh tempo '.$sale->due_at?->format('d/m/Y') : ($voided ? 'Nota dibatalkan' : 'Sudah lunas'), $payStatus === 'overdue' ? 'ri-alarm-warning-line' : 'ri-time-line', $payStatus === 'overdue' ? 'bg-rose-50 text-rose-600' : 'bg-amber-50 text-amber-600', $sale->remaining() > 0 ? 'text-rose-600' : ''],
        ['Laba kotor', Format::rupiah($profit), 'Margin '.$margin.'% dari modal '.Format::rupiah($cost), 'ri-funds-line', $profit >= 0 ? 'bg-sky-50 text-sky-600' : 'bg-rose-50 text-rose-600', $profit < 0 ? 'text-rose-600' : ''],
    ];
@endphp

<div class="flex flex-wrap items-start justify-between gap-4 mb-6">
    <div>
        <nav class="text-sm text-slate-400 mb-2">
            <a href="{{ route('sales.index') }}" class="hover:text-primary">Penjualan</a>
            <i class="ri-arrow-right-s-line align-middle"></i>
            <span class="text-slate-500">Detail</span>
        </nav>
        <div class="flex flex-wrap items-center gap-3">
            <h4 class="text-2xl font-bold m-0">Nota {{ $sale->number }}</h4>
            @include('sales._badge', ['__s' => $sale])
        </div>
        <p class="text-slate-500 mt-1 mb-0"><i class="ri-calendar-line me-1"></i>{{ $sale->sold_at->translatedFormat('l, d F Y') }}</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('sales.index') }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-white border border-gray-200 text-slate-600 hover:bg-gray-50"><i class="ri-arrow-left-line"></i>Kembali</a>
        <a href="{{ route('sales.invoice', $sale->id) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-white border border-gray-200 text-slate-600 hover:bg-gray-50"><i class="ri-file-text-line"></i>Invoice</a>
        <a href="{{ route('sales.receipt', $sale->id) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-white border border-gray-200 text-slate-600 hover:bg-gray-50"><i class="ri-receipt-line"></i>Struk</a>
        @if (! $voided)
            @can('sales.edit')
                <a href="{{ route('sales.edit', $sale->id) }}" data-modal-url="{{ route('sales.edit', $sale->id) }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-white border border-gray-200 text-slate-600 hover:bg-gray-50"><i class="ri-edit-line"></i>Ubah</a>
            @endcan
        @endif
        @if (! $voided && $sale->remaining() > 0)
            @can('payments.create')
                <a href="{{ route('payments.create', ['sale_id' => $sale->id]) }}" data-modal-url="{{ route('payments.create', ['sale_id' => $sale->id]) }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-emerald-600 hover:bg-emerald-700 text-white"><i class="ri-hand-coin-line text-lg"></i>Terima pembayaran</a>
            @endcan
        @endif
        @can('sales.create')
            <a href="{{ route('sales.create', ['customer_id' => $customer->id]) }}" data-modal-url="{{ route('sales.create', ['customer_id' => $customer->id]) }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-add-line text-lg"></i>Penjualan baru</a>
        @endcan
    </div>
</div>

@if ($voided)
    <div class="flex items-start gap-3 rounded-xl border border-rose-100 bg-rose-50 text-rose-700 px-4 py-3 mb-6">
        <i class="ri-close-circle-line text-xl leading-none mt-0.5"></i>
        <p class="m-0"><span class="font-semibold">Dibatalkan pada {{ $sale->voided_at->format('d/m/Y H:i') }}.</span> Alasan: {{ $sale->void_reason }}. Stok barang sudah dikembalikan ke batch asalnya.</p>
    </div>
@elseif ($payStatus === 'overdue')
    <div class="flex items-start gap-3 rounded-xl border border-rose-100 bg-rose-50 text-rose-700 px-4 py-3 mb-6">
        <i class="ri-alarm-warning-line text-xl leading-none mt-0.5"></i>
        <p class="m-0"><span class="font-semibold">Lewat jatuh tempo sejak {{ $sale->due_at->format('d/m/Y') }}.</span> Sisa tagihan {{ Format::rupiah($sale->remaining()) }} belum dibayar.</p>
    </div>
@endif

<div class="grid xl:grid-cols-4 sm:grid-cols-2 grid-cols-1 gap-5 mb-6">
    @foreach ($stats as [$label, $value, $hint, $icon, $tone, $valueTone])
        <div class="{{ $card }} p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-slate-500 text-sm font-medium m-0">{{ $label }}</p>
                    <h4 class="text-2xl font-bold mt-2 mb-0 truncate {{ $valueTone }}">{{ $value }}</h4>
                </div>
                <span class="shrink-0 size-11 rounded-xl inline-flex items-center justify-center text-2xl {{ $tone }}"><i class="{{ $icon }}"></i></span>
            </div>
            <p class="text-slate-400 text-xs mt-3 mb-0 truncate" title="{{ $hint }}">{{ $hint }}</p>
        </div>
    @endforeach
</div>

<div class="grid xl:grid-cols-3 gap-6 items-start">
    <div class="xl:col-span-2 space-y-6">
        {{-- Barang --}}
        <div class="{{ $card }} overflow-hidden">
            <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
                <h6 class="font-bold text-lg m-0">Barang dijual</h6>
                <span class="text-sm text-slate-400">{{ $sale->items->count() }} baris, tiap baris dari satu batch</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                            <th class="text-start font-semibold py-3 ps-6 pe-4">Produk</th>
                            <th class="text-start font-semibold py-3 px-4">Jumlah</th>
                            <th class="text-end font-semibold py-3 px-4">Harga</th>
                            <th class="text-end font-semibold py-3 px-4">Subtotal</th>
                            <th class="text-end font-semibold py-3 pe-6 ps-4">Laba</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sale->items as $it)
                            @php
                                $p = $it->product;
                                $line = $it->subtotal - $it->cost;
                                $batch = $it->batch;
                                $perUnit = $it->unit === \App\Enums\SaleUnit::Pack ? $p->pack_unit : $p->unit;
                            @endphp
                            <tr class="border-t border-gray-100 hover:bg-gray-50/60">
                                <td class="py-4 ps-6 pe-4">
                                    <div class="flex items-center gap-3">
                                        <span class="size-10 rounded-xl bg-amber-50 text-amber-600 font-bold inline-flex items-center justify-center shrink-0">{{ mb_strtoupper(mb_substr($p->name, 0, 1)) }}</span>
                                        <div class="min-w-0">
                                            <p class="font-semibold m-0">{{ $p->name }}</p>
                                            <p class="text-xs text-slate-400 m-0">Batch {{ $batch->received_at->format('d/m/y') }}@if ($batch->purchase) · {{ $batch->purchase->supplier->name }}@else · saldo awal @endif</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <p class="font-medium m-0">{{ number_format($it->quantity, 0, ',', '.') }} {{ $perUnit }}</p>
                                    @if ($it->unit === \App\Enums\SaleUnit::Pack && $it->units_per_pack > 1)<p class="text-xs text-slate-400 m-0">{{ number_format($it->total_units, 0, ',', '.') }} {{ $p->unit }}</p>@endif
                                </td>
                                <td class="py-4 px-4 text-end whitespace-nowrap">{{ Format::rupiah($it->unit_price) }}<span class="text-slate-400"> / {{ $perUnit }}</span></td>
                                <td class="py-4 px-4 text-end whitespace-nowrap font-semibold">{{ Format::rupiah($it->subtotal) }}</td>
                                <td class="py-4 pe-6 ps-4 text-end whitespace-nowrap">
                                    <p class="font-semibold m-0 {{ $line < 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ Format::rupiah($line) }}</p>
                                    <p class="text-xs text-slate-400 m-0">modal {{ Format::rupiah($it->cost) }}</p>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-gray-200 bg-gray-50/70">
                            <td colspan="3" class="py-4 ps-6 pe-4 text-end text-slate-500 font-medium">Total nota</td>
                            <td class="py-4 px-4 text-end text-lg font-extrabold whitespace-nowrap {{ $voided ? 'line-through text-slate-400' : '' }}">{{ Format::rupiah($sale->total) }}</td>
                            <td class="py-4 pe-6 ps-4 text-end font-bold whitespace-nowrap {{ $profit < 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ Format::rupiah($profit) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Pembayaran --}}
        <div class="{{ $card }} overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
                <h6 class="font-bold text-lg m-0">Pembayaran</h6>
                @if (! $voided && $sale->remaining() > 0)
                    @can('payments.create')
                        <a href="{{ route('payments.create', ['sale_id' => $sale->id]) }}" data-modal-url="{{ route('payments.create', ['sale_id' => $sale->id]) }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-hand-coin-line text-lg"></i>Terima pembayaran</a>
                    @endcan
                @endif
            </div>
            <div class="px-6 py-5">
                <div class="h-2 rounded-full bg-gray-100 overflow-hidden" role="progressbar" aria-valuenow="{{ $paidPct }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full rounded-full {{ $payStatus === 'paid' ? 'bg-emerald-500' : 'bg-primary' }}" style="width: {{ $paidPct }}%"></div>
                </div>
            </div>
            @if ($sale->allocations->isEmpty())
                <p class="px-6 pb-6 m-0 text-sm text-slate-400">Belum ada pembayaran.</p>
            @else
                <div class="overflow-x-auto border-t border-gray-100">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                                <th class="text-start font-semibold py-3 ps-6 pe-4">Tanggal</th>
                                <th class="text-start font-semibold py-3 px-4">Cara</th>
                                <th class="text-end font-semibold py-3 px-4">Jumlah</th>
                                <th class="text-start font-semibold py-3 px-4">Catatan</th>
                                <th class="text-end font-semibold py-3 pe-6 ps-4">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sale->allocations as $al)
                                @php $pay = $al->payment; @endphp
                                <tr class="border-t border-gray-100 {{ $pay->voided_at ? 'text-slate-400' : '' }}">
                                    <td class="py-3 ps-6 pe-4 whitespace-nowrap">{{ $pay->paid_at->format('d/m/Y') }}</td>
                                    <td class="py-3 px-4">{{ $pay->method->label() }}</td>
                                    <td class="py-3 px-4 text-end font-semibold whitespace-nowrap {{ $pay->voided_at ? 'line-through' : '' }}">{{ Format::rupiah($al->amount) }}</td>
                                    <td class="py-3 px-4">{{ $pay->voided_at ? 'Dibatalkan: '.$pay->void_reason : ($pay->note ?: '-') }}</td>
                                    <td class="py-3 pe-6 ps-4 text-end">
                                        @if (! $pay->voided_at)
                                            @can('payments.void')
                                                <form method="POST" action="{{ route('payments.void', $pay->id) }}" data-confirm="Batalkan pembayaran ini? Sisa tagihan nota akan dihitung ulang." data-confirm-label="Batalkan pembayaran" class="inline">
                                                    @csrf
                                                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-rose-50 text-rose-600 hover:bg-rose-100"><i class="ri-close-circle-line"></i>Batalkan</button>
                                                </form>
                                            @endcan
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="space-y-6">
        <div class="{{ $card }} p-6">
            <div class="flex items-center justify-between gap-3 mb-4">
                <h6 class="font-bold text-lg m-0">Pelanggan</h6>
                <a href="{{ route('master.customers.show', $customer->id) }}" class="text-sm font-semibold text-primary hover:underline">Lihat detail</a>
            </div>
            <div class="flex items-center gap-3">
                <span class="size-11 rounded-full bg-indigo-50 text-primary font-bold inline-flex items-center justify-center shrink-0 text-lg">{{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}</span>
                <div class="min-w-0">
                    <p class="font-semibold m-0 truncate">{{ $customer->name }}</p>
                    <p class="text-slate-400 text-sm m-0 truncate">{{ $customer->customer_type ?: 'Jenis belum diisi' }}</p>
                </div>
            </div>
            @if ($customer->whatsappUrl())
                <a href="{{ $customer->whatsappUrl() }}" target="_blank" rel="noopener" class="mt-4 inline-flex w-full items-center justify-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-emerald-50 text-emerald-600 hover:bg-emerald-100"><i class="ri-whatsapp-line text-lg"></i>Chat {{ $customer->whatsapp }}</a>
            @endif
        </div>

        <div class="{{ $card }} p-6">
            <h6 class="font-bold text-lg mb-4">Informasi</h6>
            <dl class="space-y-4 text-sm m-0">
                @foreach ([
                    ['ri-calendar-event-line', 'Tanggal jual', $sale->sold_at->format('d/m/Y')],
                    ['ri-alarm-line', 'Jatuh tempo', $sale->due_at?->format('d/m/Y') ?? '-'],
                    ['ri-sticky-note-line', 'Catatan', $sale->note ?: '-'],
                    ['ri-time-line', 'Dicatat pada', $sale->created_at->format('d/m/Y H:i')],
                ] as [$icon, $label, $value])
                    <div class="flex items-start gap-3">
                        <span class="size-9 rounded-lg bg-gray-50 text-slate-400 inline-flex items-center justify-center shrink-0 text-lg"><i class="{{ $icon }}"></i></span>
                        <div class="min-w-0">
                            <dt class="text-slate-400 text-xs">{{ $label }}</dt>
                            <dd class="m-0 font-semibold break-words">{{ $value }}</dd>
                        </div>
                    </div>
                @endforeach
            </dl>
        </div>

        @if ($sale->trayMovements->isNotEmpty())
            <div class="{{ $card }} p-6">
                <h6 class="font-bold text-lg mb-4">Krat</h6>
                <div class="space-y-3 text-sm">
                    @foreach ($sale->trayMovements as $m)
                        <div class="flex items-center justify-between gap-3">
                            <span class="inline-flex items-center gap-2 font-semibold">
                                <span class="size-9 rounded-lg inline-flex items-center justify-center text-lg {{ $m->tray_type === \App\Enums\TrayType::Paper ? 'bg-amber-50 text-amber-600' : 'bg-sky-50 text-sky-600' }}"><i class="ri-inbox-archive-line"></i></span>
                                {{ $m->tray_type->label() }}
                            </span>
                            <span class="text-end">
                                @if ($m->qty_out)<span class="block"><i class="ri-arrow-right-up-line text-rose-500"></i> keluar <strong>{{ number_format($m->qty_out, 0, ',', '.') }}</strong></span>@endif
                                @if ($m->qty_in)<span class="block"><i class="ri-arrow-left-down-line text-emerald-600"></i> kembali <strong>{{ number_format($m->qty_in, 0, ',', '.') }}</strong></span>@endif
                            </span>
                        </div>
                    @endforeach
                </div>
                <a href="{{ route('master.customers.show', $customer->id) }}" class="mt-4 block text-sm font-semibold text-primary hover:underline">Lihat saldo krat pelanggan</a>
            </div>
        @endif

        @can('sales.void')
            @unless ($voided)
                <div class="rounded-xl bg-white border border-rose-100 shadow-sm p-6">
                    <h6 class="font-bold text-lg mb-1 text-rose-600">Batalkan nota</h6>
                    @if (! $hasPayments)
                        <p class="text-slate-500 text-sm">Nota dibatalkan, bukan dihapus: riwayatnya tetap ada, stok barang dikembalikan ke batch asalnya, dan catatan krat nota ini dihapus.</p>
                        <form method="POST" action="{{ route('sales.void', $sale->id) }}" data-confirm="Batalkan nota ini? Stok barang akan dikembalikan." data-confirm-label="Batalkan nota" class="space-y-3">
                            @csrf
                            <div>
                                <input type="text" name="reason" value="{{ old('reason') }}" placeholder="Alasan pembatalan (mis. salah input)" class="form-input w-full py-2 px-3 bg-white rounded-lg outline-none border border-gray-200 focus:border-rose-400 focus:ring-0">
                                @error('reason')<p class="mt-2 text-sm text-rose-600 m-0">{{ $message }}</p>@enderror
                            </div>
                            <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg px-5 py-2 font-semibold bg-rose-600 hover:bg-rose-700 text-white"><i class="ri-close-circle-line"></i>Batalkan nota</button>
                        </form>
                    @else
                        <p class="text-slate-500 text-sm m-0"><i class="ri-lock-line me-1"></i>Nota ini sudah ada pembayarannya. Batalkan dulu pembayarannya di kartu Pembayaran, baru nota bisa dibatalkan.</p>
                    @endif
                </div>
            @endunless
        @endcan
    </div>
</div>
@endsection
