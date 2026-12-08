@extends('layouts.base')

@section('title', $title)

@section('body')
@php
    $paper = $receipt->paper;
    $printable = $paper === 80 ? 72 : 48; // lebar area cetak (mm)
@endphp

@push('styles')
<style>
    .receipt { font-family: ui-monospace, 'SFMono-Regular', Menlo, Consolas, 'Courier New', monospace; width: {{ $receipt->chars }}ch; line-height: 1.35; white-space: pre; color: #000; }
    .receipt .big { font-size: 1.35em; line-height: 1.2; }
    .receipt .c { text-align: center; }
    @page { size: {{ $paper }}mm auto; margin: 0; }
    @media print {
        .no-print { display: none !important; }
        html, body { background: #fff !important; width: {{ $paper }}mm; margin: 0; }
        .receipt-wrap { padding: 2mm {{ ($paper - $printable) / 2 }}mm !important; margin: 0 !important; box-shadow: none !important; border: 0 !important; border-radius: 0 !important; }
        .receipt { font-size: {{ round($printable / ($receipt->chars * 0.6), 2) }}mm; }
    }
</style>
@endpush

<div class="min-h-screen bg-gray-100 py-6 px-4 print:p-0 print:bg-white">
    <div class="no-print max-w-md mx-auto mb-4 space-y-3">
        <div class="flex items-center justify-between gap-3">
            <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-semibold bg-white border border-gray-200 text-slate-600 hover:bg-gray-50"><i class="ri-arrow-left-line"></i>{{ $backLabel }}</a>
            <div class="inline-flex rounded-lg border border-gray-200 bg-white p-0.5 text-sm font-semibold" role="group" aria-label="Lebar kertas">
                @foreach ([58, 80] as $w)
                    <a href="{{ request()->fullUrlWithQuery(['lebar' => $w]) }}" data-paper="{{ $w }}" class="rounded-md px-3 py-1.5 {{ $paper === $w ? 'bg-primary text-white' : 'text-slate-600 hover:bg-gray-50' }}">{{ $w }} mm</a>
                @endforeach
            </div>
        </div>
        <div class="grid grid-cols-2 gap-2">
            <a href="{{ $receipt->rawbtUrl() }}" class="inline-flex items-center justify-center gap-1.5 rounded-lg px-4 py-2.5 text-sm font-semibold bg-emerald-600 hover:bg-emerald-700 text-white"><i class="ri-bluetooth-line text-lg"></i>Cetak via RawBT</a>
            <button type="button" onclick="window.print()" class="inline-flex items-center justify-center gap-1.5 rounded-lg px-4 py-2.5 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-printer-line text-lg"></i>Cetak</button>
        </div>
        <p class="text-xs text-slate-500 m-0 leading-relaxed">
            <i class="ri-information-line"></i>
            HP Android dengan printer Bluetooth: pasang aplikasi <b>RawBT</b>, sambungkan printer di aplikasi itu, lalu tekan <b>Cetak via RawBT</b>.
            Printer yang terpasang di komputer atau HP: tekan <b>Cetak</b> dan pilih printer thermal, ukuran kertas {{ $paper }} mm, margin nol.
        </p>
    </div>

    <div class="receipt-wrap mx-auto w-fit bg-white rounded-lg border border-gray-200 shadow-sm px-4 py-5 text-[13px]">
        <div class="receipt">@foreach ($receipt->lines() as $line)<div class="{{ $line['align'] === 'center' ? 'c' : '' }} {{ $line['bold'] ? 'font-bold' : '' }} {{ $line['big'] ? 'big' : '' }}">{{ $line['text'] === '' ? ' ' : $line['text'] }}</div>@endforeach</div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Ingat lebar kertas terakhir di HP/komputer ini.
    (function () {
        var url = new URL(location.href), saved = localStorage.getItem('receipt-paper');
        if (!url.searchParams.has('lebar') && saved && saved !== '{{ $paper }}') {
            url.searchParams.set('lebar', saved);
            location.replace(url);
            return;
        }
        localStorage.setItem('receipt-paper', '{{ $paper }}');
    })();
</script>
@endpush
