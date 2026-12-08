@extends('layouts.base')

@section('title', 'Laporan '.$periodLabel)

@section('body')
@use('App\Support\Format')
@php
    $s = $summary;
    $signed = fn (int $v) => ($v < 0 ? '−' : '').Format::rupiah(abs($v));
    $cols = ['revenue' => 'Omzet', 'cogs' => 'HPP', 'gross_profit' => 'Laba kotor', 'losses' => 'Kerugian', 'expenses' => 'Pengeluaran', 'net_profit' => 'Laba bersih', 'cash_in' => 'Uang masuk', 'purchases_paid' => 'Bayar beli', 'cash_flow' => 'Arus kas'];
    $th = 'text-xs uppercase tracking-wider font-semibold py-2 px-2';
    $section = 'text-xs font-bold uppercase tracking-wider text-slate-400 m-0 mb-2';
@endphp

@push('styles')
<style>
    @page { size: A4; margin: 12mm; }
    @media print {
        .no-print { display: none !important; }
        body { background: #fff !important; }
        .sheet { box-shadow: none !important; border: 0 !important; margin: 0 !important; max-width: none !important; padding: 0 !important; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        tr, .avoid-break { break-inside: avoid; }
    }
</style>
@endpush

<div class="min-h-screen bg-gray-100 py-8 px-4 print:p-0 print:bg-white">
    <div class="no-print max-w-[210mm] mx-auto mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('reports.index', ['preset' => $preset, 'from' => $from, 'to' => $to, 'group' => $group]) }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-white border border-gray-200 text-slate-600 hover:bg-gray-50"><i class="ri-arrow-left-line"></i>Kembali ke laporan</a>
        <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-printer-line text-lg"></i>Cetak / simpan PDF</button>
    </div>

    <div class="sheet max-w-[210mm] mx-auto bg-white rounded-xl border border-gray-200 shadow-sm p-10 text-sm text-slate-700">
        <div class="flex items-start justify-between gap-6 pb-5 border-b-2 border-slate-800">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/logo.png') }}" alt="{{ $business['name'] }}" class="h-14 w-auto">
                <div>
                    <p class="text-xl font-extrabold text-slate-900 m-0">{{ $business['name'] }}</p>
                    @if ($business['address'])<p class="text-slate-500 m-0">{{ $business['address'] }}</p>@endif
                </div>
            </div>
            <div class="text-end">
                <p class="text-2xl font-extrabold tracking-wide text-slate-900 m-0">LAPORAN</p>
                <p class="font-semibold m-0 whitespace-nowrap">{{ $periodLabel }}</p>
                <p class="text-xs text-slate-400 m-0">Dicetak {{ now()->format('d/m/Y H:i') }}</p>
            </div>
        </div>

        {{-- Laba rugi dan arus kas --}}
        <div class="grid grid-cols-2 gap-8 py-6 avoid-break">
            <div>
                <p class="{{ $section }}">Laba rugi</p>
                <table class="w-full">
                    <tr><td class="py-1">Omzet penjualan</td><td class="py-1 text-end">{{ Format::rupiah($s['revenue']) }}</td></tr>
                    <tr><td class="py-1 text-slate-500">Harga pokok penjualan</td><td class="py-1 text-end text-slate-500">−{{ Format::rupiah($s['cogs']) }}</td></tr>
                    <tr class="border-t border-gray-200 font-semibold"><td class="py-1">Laba kotor</td><td class="py-1 text-end">{{ $signed($s['gross_profit']) }}</td></tr>
                    <tr><td class="py-1 text-slate-500">Kerugian stok</td><td class="py-1 text-end text-slate-500">{{ $s['losses'] < 0 ? '+' : '−' }}{{ Format::rupiah(abs($s['losses'])) }}</td></tr>
                    <tr><td class="py-1 text-slate-500">Pengeluaran operasional</td><td class="py-1 text-end text-slate-500">−{{ Format::rupiah($s['expenses']) }}</td></tr>
                    <tr class="border-t-2 border-slate-800 font-extrabold text-base"><td class="pt-2">Laba bersih</td><td class="pt-2 text-end {{ $s['net_profit'] < 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ $signed($s['net_profit']) }}</td></tr>
                </table>
            </div>
            <div>
                <p class="{{ $section }}">Arus kas</p>
                <table class="w-full">
                    <tr><td class="py-1">Uang masuk dari pelanggan</td><td class="py-1 text-end">{{ Format::rupiah($s['cash_in']) }}</td></tr>
                    <tr><td class="py-1 text-slate-500">Pembayaran pembelian</td><td class="py-1 text-end text-slate-500">−{{ Format::rupiah($s['purchases_paid']) }}</td></tr>
                    <tr><td class="py-1 text-slate-500">Pengeluaran operasional</td><td class="py-1 text-end text-slate-500">−{{ Format::rupiah($s['expenses']) }}</td></tr>
                    <tr class="border-t-2 border-slate-800 font-extrabold text-base"><td class="pt-2">Arus kas bersih</td><td class="pt-2 text-end {{ $s['cash_flow'] < 0 ? 'text-rose-600' : '' }}">{{ $signed($s['cash_flow']) }}</td></tr>
                </table>
                <p class="{{ $section }} mt-5">Posisi per {{ now()->format('d/m/Y') }}</p>
                <table class="w-full">
                    <tr><td class="py-0.5 text-slate-500">Piutang pelanggan</td><td class="py-0.5 text-end">{{ Format::rupiah($position['receivable']) }}</td></tr>
                    <tr><td class="py-0.5 text-slate-500">Hutang ke supplier</td><td class="py-0.5 text-end">{{ Format::rupiah($position['payable']) }}</td></tr>
                    <tr><td class="py-0.5 text-slate-500">Nilai stok (modal)</td><td class="py-0.5 text-end">{{ Format::rupiah($position['stock']) }}</td></tr>
                </table>
            </div>
        </div>

        {{-- Per periode --}}
        <p class="{{ $section }}">Rincian {{ $group === 'month' ? 'per bulan' : 'per hari' }}</p>
        <table class="w-full text-[11px] leading-tight mb-6 [&_td]:px-1.5 [&_th]:px-1.5">
            <thead>
                <tr class="bg-slate-800 text-white">
                    <th class="{{ $th }} text-start normal-case tracking-normal">{{ $group === 'month' ? 'Bulan' : 'Tanggal' }}</th>
                    @foreach ($cols as $label)<th class="{{ $th }} text-end normal-case tracking-normal">{{ $label }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($periods as $r)
                    <tr class="border-b border-gray-100">
                        <td class="py-1.5 px-2 whitespace-nowrap">{{ $group === 'month' ? $r['label'] : \Illuminate\Support\Carbon::parse($r['key'])->format('d/m/Y') }}</td>
                        @foreach (array_keys($cols) as $k)
                            <td class="py-1.5 px-2 text-end whitespace-nowrap {{ $r[$k] < 0 ? 'text-rose-600' : '' }}">{{ $r[$k] ? number_format($r[$k], 0, ',', '.') : '-' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-slate-800 font-bold">
                    <td class="py-2 px-2">Total</td>
                    @foreach (array_keys($cols) as $k)
                        <td class="py-2 px-2 text-end whitespace-nowrap">{{ number_format($s[$k], 0, ',', '.') }}</td>
                    @endforeach
                </tr>
            </tfoot>
        </table>

        <div class="grid grid-cols-2 gap-8">
            <div class="avoid-break">
                <p class="{{ $section }}">Penjualan per produk</p>
                <table class="w-full text-xs">
                    <thead><tr class="border-b-2 border-slate-800"><th class="{{ $th }} text-start ps-0">Produk</th><th class="{{ $th }} text-end">Terjual</th><th class="{{ $th }} text-end">Omzet</th><th class="{{ $th }} text-end pe-0">Laba</th></tr></thead>
                    <tbody>
                        @forelse ($products as $p)
                            <tr class="border-b border-gray-100">
                                <td class="py-1.5 pe-2">{{ $p['product']->name }}</td>
                                <td class="py-1.5 px-2 text-end whitespace-nowrap">{{ $p['product']->format($p['units']) }}</td>
                                <td class="py-1.5 px-2 text-end whitespace-nowrap">{{ number_format($p['revenue'], 0, ',', '.') }}</td>
                                <td class="py-1.5 ps-2 text-end whitespace-nowrap">{{ number_format($p['profit'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-2 text-slate-400">Tidak ada penjualan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="avoid-break">
                <p class="{{ $section }}">Pengeluaran per kategori</p>
                <table class="w-full text-xs">
                    <thead><tr class="border-b-2 border-slate-800"><th class="{{ $th }} text-start ps-0">Kategori</th><th class="{{ $th }} text-end">Catatan</th><th class="{{ $th }} text-end pe-0">Jumlah</th></tr></thead>
                    <tbody>
                        @forelse ($categories as $c)
                            <tr class="border-b border-gray-100">
                                <td class="py-1.5 pe-2">{{ $c['category'] }}</td>
                                <td class="py-1.5 px-2 text-end">{{ $c['count'] }}</td>
                                <td class="py-1.5 ps-2 text-end whitespace-nowrap">{{ number_format($c['amount'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-2 text-slate-400">Tidak ada pengeluaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="avoid-break mt-6">
            <p class="{{ $section }}">Pelanggan teratas</p>
            <table class="w-full text-xs">
                <thead><tr class="border-b-2 border-slate-800"><th class="{{ $th }} text-start ps-0">Pelanggan</th><th class="{{ $th }} text-end">Nota</th><th class="{{ $th }} text-end">Total belanja</th><th class="{{ $th }} text-end pe-0">Belum dibayar</th></tr></thead>
                <tbody>
                    @forelse ($customers as $c)
                        <tr class="border-b border-gray-100">
                            <td class="py-1.5 pe-2">{{ $c['customer']->name }}</td>
                            <td class="py-1.5 px-2 text-end">{{ $c['count'] }}</td>
                            <td class="py-1.5 px-2 text-end whitespace-nowrap">{{ number_format($c['revenue'], 0, ',', '.') }}</td>
                            <td class="py-1.5 ps-2 text-end whitespace-nowrap">{{ number_format($c['receivable'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-2 text-slate-400">Tidak ada penjualan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="text-xs text-slate-400 mt-8 mb-0">Angka dalam rupiah. Nota, pembelian, pembayaran, dan pengeluaran yang dibatalkan tidak dihitung.</p>
    </div>
</div>
@endsection
