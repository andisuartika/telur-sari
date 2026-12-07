@php
    use App\Support\Format;

    $card = 'rounded-xl bg-white border border-gray-100 shadow-sm';
    $totalOpen = $receivable['overdue']->count() + $receivable['upcoming']->count();
    $open = $receivable['overdue']->concat($receivable['upcoming']);
    $profitUp = $month['net_profit'] >= 0;
    $margin = $month['revenue'] > 0 ? round($month['gross_profit'] / $month['revenue'] * 100, 1) : 0;

    $stats = [
        ['Nilai stok (modal)', Format::rupiah($stock_cost), $stock_products.' produk punya stok', 'ri-stack-line', 'bg-amber-50 text-amber-600', ''],
        ['Omzet '.$month_label, Format::rupiah($month['revenue']), 'Laba kotor '.Format::rupiah($month['gross_profit']).' · '.$margin.'%', 'ri-line-chart-line', 'bg-indigo-50 text-primary', ''],
        ['Laba bersih '.$month_label, Format::rupiah($month['net_profit']), 'Setelah HPP, telur rusak, dan pengeluaran', $profitUp ? 'ri-funds-line' : 'ri-arrow-down-circle-line', $profitUp ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600', $profitUp ? '' : 'text-rose-600'],
        ['Piutang berjalan', Format::rupiah($receivable['total']), $totalOpen.' nota belum lunas', 'ri-hand-coin-line', 'bg-sky-50 text-sky-600', ''],
    ];
@endphp
@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', '')

@section('content')
{{-- Sambutan --}}
<div class="flex flex-wrap items-end justify-between gap-2 mb-6">
    <div>
        <h4 class="text-2xl font-bold">Halo, {{ auth()->user()->name }} 👋</h4>
        <p class="text-slate-500 mt-1">{{ today()->translatedFormat('l, d F Y') }} · ringkasan usaha Telur Sari</p>
    </div>
</div>

{{-- Peringatan piutang lewat tempo --}}
@if ($receivable['overdue']->isNotEmpty())
    <div class="flex items-start gap-3 rounded-xl border border-rose-100 bg-rose-50 text-rose-700 px-4 py-3 mb-6">
        <i class="ri-alarm-warning-line text-xl leading-none mt-0.5"></i>
        <p class="m-0">
            <span class="font-semibold">{{ $receivable['overdue']->count() }} nota lewat jatuh tempo</span>
            dengan total tagihan <span class="font-semibold">{{ Format::rupiah($receivable['overdue_total']) }}</span>.
            Segera ditagih (lihat daftar piutang di bawah).
        </p>
    </div>
@endif

{{-- Kartu ringkasan --}}
<div class="grid xl:grid-cols-4 sm:grid-cols-2 grid-cols-1 gap-5">
    @foreach ($stats as [$label, $value, $hint, $icon, $tone, $valueTone])
        <div class="{{ $card }} p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-slate-500 text-sm font-medium">{{ $label }}</p>
                    <h4 class="text-2xl font-bold mt-2 truncate {{ $valueTone }}">{{ $value }}</h4>
                </div>
                <span class="shrink-0 size-11 rounded-xl inline-flex items-center justify-center text-2xl {{ $tone }}"><i class="{{ $icon }}"></i></span>
            </div>
            <p class="text-slate-400 text-xs mt-3 mb-0">{{ $hint }}</p>
        </div>
    @endforeach
</div>

{{-- Grafik --}}
<div class="grid xl:grid-cols-3 gap-5 mt-5">
    <div class="{{ $card }} p-5 xl:col-span-2">
        <div class="flex items-center justify-between mb-2">
            <div>
                <h6 class="font-bold text-base m-0">Omzet dan laba kotor</h6>
                <p class="text-slate-400 text-sm m-0">14 hari terakhir</p>
            </div>
        </div>
        <div id="trend-chart" class="-mx-2"></div>
    </div>

    <div class="{{ $card }} p-5">
        <h6 class="font-bold text-base m-0">Komposisi stok</h6>
        <p class="text-slate-400 text-sm m-0">Per produk, menurut nilai modal</p>
        @if ($stock_cost > 0)
            <div id="stock-chart" class="mt-3"></div>
        @else
            <div class="text-center text-slate-400 py-12">
                <i class="ri-inbox-line text-4xl"></i>
                <p class="mt-2 mb-0">Belum ada stok</p>
            </div>
        @endif
    </div>
</div>

{{-- Stok per produk dan batch --}}
<div class="mt-8 mb-4 flex items-center justify-between">
    <h6 class="font-bold text-lg m-0">Stok per produk dan batch</h6>
    <span class="text-slate-400 text-sm">Dipilih manual saat menjual</span>
</div>

@if ($stock->isEmpty())
    <div class="{{ $card }} p-10 text-center text-slate-400">
        <i class="ri-database-2-line text-4xl"></i>
        <p class="mt-2 mb-0">Belum ada produk aktif. Jalankan <code>php artisan db:seed</code>.</p>
    </div>
@else
    <div class="grid xl:grid-cols-3 md:grid-cols-2 gap-5">
        @foreach ($stock as $row)
            <div class="{{ $card }} p-5 flex flex-col">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-bold m-0">{{ $row['type']->name }}</p>
                        <p class="text-slate-400 text-sm m-0">Nilai modal {{ Format::rupiah($row['cost']) }}</p>
                    </div>
                    @if ($row['qty'] === 0)
                        <span class="text-xs font-semibold rounded-full px-2.5 py-1 bg-rose-50 text-rose-600">Habis</span>
                    @else
                        <span class="text-xs font-semibold rounded-full px-2.5 py-1 bg-emerald-50 text-emerald-600">{{ $row['batches']->count() }} batch</span>
                    @endif
                </div>

                <p class="text-3xl font-bold mt-4 mb-0 {{ $row['qty'] === 0 ? 'text-slate-300' : '' }}">{{ $row['type']->format($row['qty']) }}</p>
                <p class="text-slate-400 text-xs mt-1">{{ $row['type']->packRule() }}</p>

                @if ($row['batches']->isNotEmpty())
                    <ul class="list-none p-0 m-0 mt-4 pt-4 border-t border-gray-100 space-y-4">
                        @foreach ($row['batches'] as $batch)
                            @php $pct = $batch->qty_in > 0 ? round($batch->qty_remaining / $batch->qty_in * 100) : 0; @endphp
                            <li>
                                <div class="flex justify-between gap-2 text-sm">
                                    <span class="font-semibold truncate">{{ $batch->purchase?->supplier?->name ?? 'Saldo awal' }}</span>
                                    <span class="font-semibold shrink-0">{{ $row['type']->format($batch->qty_remaining, $batch->units_per_pack) }}</span>
                                </div>
                                <div class="flex justify-between gap-2 text-xs text-slate-400 mt-0.5">
                                    <span>{{ $batch->received_at->format('d M Y') }} · modal {{ Format::rupiah($batch->price_per_pack) }}/{{ $batch->units_per_pack > 1 ? $row['type']->pack_unit : $row['type']->unit }}</span>
                                    <span>{{ $pct }}% sisa</span>
                                </div>
                                <div class="h-1.5 rounded-full bg-gray-100 mt-2 overflow-hidden">
                                    <div class="h-full rounded-full {{ $pct <= 20 ? 'bg-amber-500' : 'bg-primary' }}" style="width: {{ $pct }}%"></div>
                                </div>
                                @if ($batch->suggested_price_per_pack)
                                    <p class="text-xs text-slate-400 mt-1 mb-0">Harga jual saran {{ Format::rupiah($batch->suggested_price_per_pack) }}/{{ $batch->units_per_pack > 1 ? $row['type']->pack_unit : $row['type']->unit }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endforeach
    </div>
@endif

{{-- Piutang --}}
<div class="{{ $card }} mt-8">
    <div class="flex flex-wrap items-center justify-between gap-2 p-5 pb-3">
        <div>
            <h6 class="font-bold text-lg m-0">Piutang belum lunas</h6>
            <p class="text-slate-400 text-sm m-0">Jatuh tempo terdekat di atas</p>
        </div>
        @if ($totalOpen > 0)
            <span class="text-sm text-slate-500">Total <span class="font-bold text-slate-900">{{ Format::rupiah($receivable['total']) }}</span></span>
        @endif
    </div>

    @if ($open->isEmpty())
        <div class="text-center text-slate-400 py-12">
            <i class="ri-checkbox-circle-line text-4xl text-emerald-500"></i>
            <p class="mt-2 mb-0">Tidak ada piutang. Semua nota lunas.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                        <th class="text-start font-semibold py-3 ps-5 pe-3">Pelanggan</th>
                        <th class="text-start font-semibold py-3 px-3">Nota</th>
                        <th class="text-start font-semibold py-3 px-3">Jatuh tempo</th>
                        <th class="text-start font-semibold py-3 px-3">Status</th>
                        <th class="text-end font-semibold py-3 px-3">Total</th>
                        <th class="text-end font-semibold py-3 ps-3 pe-5">Sisa tagihan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($open as $sale)
                        @php
                            $days = $sale->due_at ? today()->diffInDays($sale->due_at, false) : null; // negatif = lewat
                            [$badge, $text] = match (true) {
                                $days === null => ['bg-gray-100 text-slate-500', 'Tanpa tempo'],
                                $days < 0 => ['bg-rose-50 text-rose-600', 'Lewat '.abs((int) $days).' hari'],
                                $days == 0 => ['bg-amber-50 text-amber-600', 'Jatuh tempo hari ini'],
                                default => ['bg-sky-50 text-sky-600', (int) $days.' hari lagi'],
                            };
                        @endphp
                        <tr class="border-t border-gray-100 hover:bg-gray-50/60">
                            <td class="py-3 ps-5 pe-3">
                                <div class="flex items-center gap-3">
                                    <span class="size-9 rounded-full bg-indigo-50 text-primary font-bold inline-flex items-center justify-center shrink-0">{{ mb_strtoupper(mb_substr($sale->customer->name, 0, 1)) }}</span>
                                    <span class="font-semibold">{{ $sale->customer->name }}</span>
                                </div>
                            </td>
                            <td class="py-3 px-3 text-slate-500">
                                {{ $sale->number }}
                                <span class="block text-xs text-slate-400">{{ $sale->sold_at->format('d M Y') }}</span>
                            </td>
                            <td class="py-3 px-3">{{ $sale->due_at?->format('d M Y') ?? '-' }}</td>
                            <td class="py-3 px-3"><span class="text-xs font-semibold rounded-full px-2.5 py-1 {{ $badge }}">{{ $text }}</span></td>
                            <td class="py-3 px-3 text-end text-slate-500">{{ Format::rupiah($sale->total) }}</td>
                            <td class="py-3 ps-3 pe-5 text-end font-bold">{{ Format::rupiah($sale->remaining()) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/libs/apexcharts/apexcharts.min.js') }}"></script>
<script>
    const rupiah = (v) => 'Rp' + Number(v).toLocaleString('id-ID');
    const compact = (v) => v >= 1e6 ? (v / 1e6).toLocaleString('id-ID', {maximumFractionDigits: 1}) + ' jt' : v >= 1e3 ? Math.round(v / 1e3) + ' rb' : v;

    new ApexCharts(document.querySelector('#trend-chart'), {
        chart: { type: 'area', height: 300, toolbar: { show: false }, fontFamily: 'Nunito, sans-serif', zoom: { enabled: false } },
        series: [
            { name: 'Omzet', data: @json($trend['revenue']) },
            { name: 'Laba kotor', data: @json($trend['profit']) },
        ],
        xaxis: { categories: @json($trend['labels']), axisBorder: { show: false }, axisTicks: { show: false }, labels: { style: { colors: '#94a3b8' } } },
        yaxis: { labels: { formatter: compact, style: { colors: '#94a3b8' } } },
        colors: ['#4f39f6', '#10b981'],
        stroke: { curve: 'straight', width: 3 },
        markers: { size: 4, strokeWidth: 2, strokeColors: '#fff', hover: { size: 6 } },
        fill: { type: 'gradient', gradient: { opacityFrom: 0.28, opacityTo: 0.02 } },
        dataLabels: { enabled: false },
        grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
        legend: { position: 'top', horizontalAlign: 'right', markers: { shape: 'circle' } },
        tooltip: { y: { formatter: rupiah } },
        noData: { text: 'Belum ada penjualan' },
    }).render();

    @if ($stock_cost > 0)
    new ApexCharts(document.querySelector('#stock-chart'), {
        chart: { type: 'donut', height: 300, fontFamily: 'Nunito, sans-serif' },
        series: @json($stock->map(fn ($r) => $r['cost'])->values()),
        labels: @json($stock->map(fn ($r) => $r['type']->name)->values()),
        colors: ['#f59e0b', '#4f39f6', '#10b981', '#0ea5e9', '#f43f5e'],
        dataLabels: { enabled: false },
        stroke: { width: 2, colors: ['#fff'] },
        legend: { position: 'bottom', markers: { shape: 'circle' } },
        plotOptions: { pie: { donut: { size: '68%', labels: { show: true, total: { show: true, label: 'Total', formatter: (w) => compact(w.globals.seriesTotals.reduce((a, b) => a + b, 0)) } } } } },
        tooltip: { y: { formatter: rupiah } },
    }).render();
    @endif
</script>
@endpush
