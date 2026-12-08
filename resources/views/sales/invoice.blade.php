@extends('layouts.base')

@section('title', 'Invoice '.$sale->number)

@section('body')
@use('App\Support\Format')
@php
    $customer = $sale->customer;
    $voided = $sale->status === \App\Enums\SaleStatus::Void;
    $status = $sale->paymentStatus();
    [$stamp, $stampTone] = match ($status) {
        'voided' => ['DIBATALKAN', 'border-rose-500 text-rose-500'],
        'paid' => ['LUNAS', 'border-emerald-500 text-emerald-600'],
        'overdue' => ['LEWAT TEMPO', 'border-rose-500 text-rose-500'],
        'partial' => ['DIBAYAR SEBAGIAN', 'border-sky-500 text-sky-600'],
        default => ['BELUM DIBAYAR', 'border-amber-500 text-amber-600'],
    };
    $payments = $sale->allocations->filter(fn ($a) => $a->payment && ! $a->payment->voided_at)->sortBy(fn ($a) => $a->payment->paid_at);

    $waText = "Halo {$customer->name},\nberikut invoice {$sale->number} dari {$business['name']}:\n"
        .$sale->items->map(fn ($it) => '- '.$it->product->name.' '.number_format($it->quantity, 0, ',', '.').' '.($it->unit === \App\Enums\SaleUnit::Pack ? $it->product->pack_unit : $it->product->unit).' x '.Format::rupiah($it->unit_price).' = '.Format::rupiah($it->subtotal))->implode("\n")
        ."\nTotal: ".Format::rupiah($sale->total)
        .($sale->paid_amount > 0 ? "\nDibayar: ".Format::rupiah($sale->paid_amount) : '')
        .($sale->remaining() > 0 ? "\nSisa tagihan: ".Format::rupiah($sale->remaining()).' (jatuh tempo '.$sale->due_at?->format('d/m/Y').')' : "\nStatus: Lunas")
        .($business['bank'] && $sale->remaining() > 0 ? "\nTransfer ke: ".$business['bank'] : '')
        ."\n\n".$business['invoice_note'];
    $waUrl = $customer->whatsappUrl() ? $customer->whatsappUrl().'?text='.rawurlencode($waText) : null;
@endphp

@push('styles')
<style>
    @page { size: A4; margin: 14mm; }
    @media print {
        .no-print { display: none !important; }
        body { background: #fff !important; }
        .invoice-sheet { box-shadow: none !important; border: 0 !important; margin: 0 !important; max-width: none !important; padding: 0 !important; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
@endpush

<div class="min-h-screen bg-gray-100 py-8 px-4 print:p-0 print:bg-white">
    {{-- Bar aksi (tidak ikut tercetak) --}}
    <div class="no-print max-w-[210mm] mx-auto mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('sales.show', $sale->id) }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-white border border-gray-200 text-slate-600 hover:bg-gray-50"><i class="ri-arrow-left-line"></i>Kembali ke nota</a>
        <div class="flex flex-wrap gap-2">
            @if ($waUrl)
                <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-emerald-600 hover:bg-emerald-700 text-white"><i class="ri-whatsapp-line text-lg"></i>Kirim ringkasan ke WA</a>
            @endif
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-printer-line text-lg"></i>Cetak / simpan PDF</button>
        </div>
    </div>

    <div class="invoice-sheet relative max-w-[210mm] mx-auto bg-white rounded-xl border border-gray-200 shadow-sm p-10 text-sm text-slate-700 overflow-hidden">
        @if ($voided)
            <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                <span class="-rotate-12 text-7xl font-extrabold tracking-widest text-rose-500/15">DIBATALKAN</span>
            </div>
        @endif

        {{-- Kepala --}}
        <div class="flex items-start justify-between gap-6 pb-6 border-b-2 border-slate-800">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/logo.png') }}" alt="{{ $business['name'] }}" class="h-16 w-auto">
                <div>
                    <p class="text-xl font-extrabold text-slate-900 m-0">{{ $business['name'] }}</p>
                    @if ($business['tagline'])<p class="text-slate-500 m-0">{{ $business['tagline'] }}</p>@endif
                    @if ($business['address'])<p class="text-slate-500 m-0">{{ $business['address'] }}</p>@endif
                    @if ($business['phone'])<p class="text-slate-500 m-0">Telp/WA {{ $business['phone'] }}</p>@endif
                </div>
            </div>
            <div class="text-end">
                <p class="text-3xl font-extrabold tracking-wide text-slate-900 m-0">INVOICE</p>
                <p class="font-semibold m-0 mt-1">{{ $sale->number }}</p>
                <span class="inline-block mt-2 rounded border-2 px-2.5 py-0.5 text-xs font-extrabold tracking-wider {{ $stampTone }}">{{ $stamp }}</span>
            </div>
        </div>

        {{-- Pihak dan tanggal --}}
        <div class="grid grid-cols-2 gap-8 py-6">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400 m-0 mb-1">Ditagihkan kepada</p>
                <p class="text-base font-bold text-slate-900 m-0">{{ $customer->name }}</p>
                @if ($customer->contact_name)<p class="m-0">u.p. {{ $customer->contact_name }}</p>@endif
                @if ($customer->address)<p class="m-0 text-slate-500">{{ $customer->address }}</p>@endif
                @if ($customer->whatsapp || $customer->phone)<p class="m-0 text-slate-500">{{ $customer->whatsapp ?: $customer->phone }}</p>@endif
            </div>
            <div>
                <table class="ms-auto text-sm">
                    <tr><td class="pe-6 py-0.5 text-slate-400">Tanggal</td><td class="py-0.5 font-semibold text-end">{{ $sale->sold_at->translatedFormat('d F Y') }}</td></tr>
                    @if (! $voided && $sale->remaining() > 0)
                        <tr><td class="pe-6 py-0.5 text-slate-400">Jatuh tempo</td><td class="py-0.5 font-semibold text-end {{ $status === 'overdue' ? 'text-rose-600' : '' }}">{{ $sale->due_at?->translatedFormat('d F Y') ?? '-' }}</td></tr>
                    @endif
                    <tr><td class="pe-6 py-0.5 text-slate-400">No. invoice</td><td class="py-0.5 font-semibold text-end">{{ $sale->number }}</td></tr>
                </table>
            </div>
        </div>

        {{-- Barang --}}
        <table class="w-full">
            <thead>
                <tr class="bg-slate-800 text-white text-xs uppercase tracking-wider">
                    <th class="text-start font-semibold py-2.5 px-3 w-10">No</th>
                    <th class="text-start font-semibold py-2.5 px-3">Barang</th>
                    <th class="text-end font-semibold py-2.5 px-3">Jumlah</th>
                    <th class="text-end font-semibold py-2.5 px-3">Harga</th>
                    <th class="text-end font-semibold py-2.5 px-3">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sale->items as $n => $it)
                    @php $unit = $it->unit === \App\Enums\SaleUnit::Pack ? $it->product->pack_unit : $it->product->unit; @endphp
                    <tr class="border-b border-gray-200">
                        <td class="py-3 px-3 text-slate-400">{{ $n + 1 }}</td>
                        <td class="py-3 px-3">
                            <p class="font-semibold text-slate-900 m-0">{{ $it->product->name }}</p>
                            @if ($it->unit === \App\Enums\SaleUnit::Pack && $it->units_per_pack > 1)<p class="text-xs text-slate-400 m-0">{{ number_format($it->total_units, 0, ',', '.') }} {{ $it->product->unit }}</p>@endif
                        </td>
                        <td class="py-3 px-3 text-end whitespace-nowrap">{{ number_format($it->quantity, 0, ',', '.') }} {{ $unit }}</td>
                        <td class="py-3 px-3 text-end whitespace-nowrap">{{ Format::rupiah($it->unit_price) }}</td>
                        <td class="py-3 px-3 text-end whitespace-nowrap font-semibold text-slate-900">{{ Format::rupiah($it->subtotal) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- Ringkasan --}}
        <div class="flex justify-between gap-8 pt-6">
            <div class="max-w-xs">
                @if ($payments->isNotEmpty())
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400 m-0 mb-1">Riwayat pembayaran</p>
                    <table class="text-sm">
                        @foreach ($payments as $al)
                            <tr>
                                <td class="pe-4 py-0.5 text-slate-500">{{ $al->payment->paid_at->format('d/m/Y') }}</td>
                                <td class="pe-4 py-0.5 text-slate-500">{{ $al->payment->method->label() }}</td>
                                <td class="py-0.5 text-end font-semibold">{{ Format::rupiah($al->amount) }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif
                @if ($sale->trayMovements->isNotEmpty())
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400 m-0 {{ $payments->isNotEmpty() ? 'mt-4' : '' }} mb-1">Krat</p>
                    <table class="text-sm">
                        @foreach ($sale->trayMovements as $m)
                            <tr>
                                <td class="pe-4 py-0.5 text-slate-500">{{ $m->tray_type->label() }}</td>
                                <td class="py-0.5">{{ collect([$m->qty_out ? 'dibawa '.$m->qty_out : null, $m->qty_in ? 'kembali '.$m->qty_in : null])->filter()->implode(', ') }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif
                @if ($sale->note)
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400 m-0 mt-4 mb-1">Catatan</p>
                    <p class="m-0">{{ $sale->note }}</p>
                @endif
            </div>
            <table class="w-72 text-sm">
                <tr><td class="py-1 text-slate-500">Total</td><td class="py-1 text-end font-semibold">{{ Format::rupiah($sale->total) }}</td></tr>
                <tr><td class="py-1 text-slate-500">Dibayar</td><td class="py-1 text-end font-semibold">{{ Format::rupiah($voided ? 0 : $sale->paid_amount) }}</td></tr>
                <tr class="border-t-2 border-slate-800">
                    <td class="pt-2 font-bold text-slate-900">Sisa tagihan</td>
                    <td class="pt-2 text-end text-lg font-extrabold {{ $sale->remaining() > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ Format::rupiah($sale->remaining()) }}</td>
                </tr>
            </table>
        </div>

        {{-- Kaki --}}
        <div class="grid grid-cols-2 gap-8 mt-10 pt-6 border-t border-gray-200">
            <div>
                @if ($business['bank'] && $sale->remaining() > 0)
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400 m-0 mb-1">Pembayaran transfer</p>
                    <p class="font-semibold text-slate-900 m-0">{{ $business['bank'] }}</p>
                    <p class="text-xs text-slate-400 m-0 mt-1">Cantumkan nomor invoice {{ $sale->number }} saat transfer.</p>
                @endif
                <p class="text-slate-500 m-0 {{ $business['bank'] && $sale->remaining() > 0 ? 'mt-4' : '' }}">{{ $business['invoice_note'] }}</p>
            </div>
            <div class="text-center">
                <p class="text-slate-500 m-0">Hormat kami,</p>
                <div class="h-16"></div>
                <p class="font-semibold text-slate-900 m-0 border-t border-gray-300 inline-block px-8 pt-1">{{ $business['name'] }}</p>
            </div>
        </div>
    </div>
</div>
@endsection
