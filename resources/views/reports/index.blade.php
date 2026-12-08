@extends('layouts.app')

@section('title', 'Laporan')
@section('heading', '')

@section('content')
@use('App\Support\Format')
@php
    $card = 'rounded-xl bg-white border border-gray-100 shadow-sm';
    $s = $summary;
    $margin = $s['revenue'] > 0 ? round($s['gross_profit'] / $s['revenue'] * 100, 1) : 0;
    $netMargin = $s['revenue'] > 0 ? round($s['net_profit'] / $s['revenue'] * 100, 1) : 0;
    $query = ['preset' => $preset, 'from' => $from, 'to' => $to, 'group' => $group];
    $signed = fn (int $v) => ($v < 0 ? '−' : '').Format::rupiah(abs($v));
    $cards = [
        ['Omzet', Format::rupiah($s['revenue']), 'Nilai nota penjualan', 'ri-line-chart-line', 'bg-indigo-50 text-primary', ''],
        ['Laba kotor', $signed($s['gross_profit']), 'Margin '.$margin.'% dari omzet', 'ri-funds-line', 'bg-sky-50 text-sky-600', $s['gross_profit'] < 0 ? 'text-rose-600' : ''],
        ['Laba bersih', $signed($s['net_profit']), 'Setelah kerugian stok dan pengeluaran ('.$netMargin.'%)', 'ri-trophy-line', $s['net_profit'] >= 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600', $s['net_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600'],
        ['Arus kas', $signed($s['cash_flow']), 'Uang masuk dikurangi uang keluar', 'ri-exchange-dollar-line', $s['cash_flow'] >= 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600', $s['cash_flow'] < 0 ? 'text-rose-600' : ''],
    ];
    $sel = 'form-input w-full py-2 px-3 h-10 text-sm bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0';
    $line = fn ($label, $value, $strong = false, $tone = '') => compact('label', 'value', 'strong', 'tone');
@endphp

<div class="flex flex-wrap items-start justify-between gap-3 mb-6">
    <div>
        <h4 class="text-2xl font-bold m-0">Laporan</h4>
        <p class="text-slate-500 mt-1 mb-0"><i class="ri-calendar-line me-1"></i>{{ $periodLabel }}</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('reports.export', $query) }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-emerald-600 hover:bg-emerald-700 text-white"><i class="ri-file-excel-2-line text-lg"></i>Export Excel</a>
        <a href="{{ route('reports.print', $query) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-white border border-gray-200 text-slate-600 hover:bg-gray-50"><i class="ri-printer-line text-lg"></i>Cetak / PDF</a>
    </div>
</div>

{{-- Pilihan periode --}}
<form method="GET" class="{{ $card }} p-4 mb-6 flex flex-wrap items-center gap-3">
    <span class="inline-flex items-center gap-1 text-sm font-semibold text-slate-500"><i class="ri-filter-3-line text-base"></i>Periode</span>
    <div class="w-44">
        <select name="preset" data-combobox data-autosubmit-change aria-label="Periode" class="{{ $sel }}">
            @foreach ($presets as $val => $label)
                <option value="{{ $val }}" @selected($preset === $val)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="inline-flex items-center h-10 rounded-lg border border-gray-200 bg-white text-sm text-slate-700 focus-within:border-primary overflow-hidden">
        <input type="date" name="from" value="{{ $from }}" aria-label="Dari tanggal" onchange="this.form.preset.value='custom'" data-autosubmit-change class="border-0 bg-transparent h-full py-1 px-3 w-[9.5rem] text-sm focus:ring-0">
        <span class="select-none text-slate-400">–</span>
        <input type="date" name="to" value="{{ $to }}" aria-label="Sampai tanggal" onchange="this.form.preset.value='custom'" data-autosubmit-change class="border-0 bg-transparent h-full py-1 px-3 w-[9.5rem] text-sm focus:ring-0">
    </div>
    <input type="hidden" name="group" value="{{ $group }}">
    <div class="ms-auto inline-flex rounded-lg border border-gray-200 bg-gray-50 p-0.5 text-sm font-semibold">
        @foreach (['day' => 'Harian', 'month' => 'Bulanan'] as $val => $label)
            <a href="{{ route('reports.index', ['group' => $val] + $query) }}" class="rounded-md py-1.5 px-4 {{ $group === $val ? 'bg-white text-primary shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">{{ $label }}</a>
        @endforeach
    </div>
</form>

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

{{-- Laba rugi, arus kas, posisi --}}
<div class="grid xl:grid-cols-3 gap-6 mb-6 items-start">
    @foreach ([
        ['Laba rugi', 'ri-file-chart-line', [
            $line('Omzet penjualan', Format::rupiah($s['revenue'])),
            $line('Harga pokok penjualan (HPP)', '−'.Format::rupiah($s['cogs']), false, 'text-slate-500'),
            $line('Laba kotor', $signed($s['gross_profit']), true),
            $line('Kerugian stok (retak, busuk, selisih)', ($s['losses'] < 0 ? '+' : '−').Format::rupiah(abs($s['losses'])), false, 'text-slate-500'),
            $line('Pengeluaran operasional', '−'.Format::rupiah($s['expenses']), false, 'text-slate-500'),
            $line('Laba bersih', $signed($s['net_profit']), true, $s['net_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600'),
        ]],
        ['Arus kas', 'ri-exchange-dollar-line', [
            $line('Uang masuk dari pelanggan', Format::rupiah($s['cash_in'])),
            $line('Pembayaran pembelian ke supplier', '−'.Format::rupiah($s['purchases_paid']), false, 'text-slate-500'),
            $line('Pengeluaran operasional', '−'.Format::rupiah($s['expenses']), false, 'text-slate-500'),
            $line('Arus kas bersih', $signed($s['cash_flow']), true, $s['cash_flow'] >= 0 ? 'text-emerald-600' : 'text-rose-600'),
            $line('Nilai pembelian di periode ini', Format::rupiah($s['purchases']), false, 'text-slate-500'),
        ]],
        ['Posisi saat ini', 'ri-scales-3-line', [
            $line('Piutang pelanggan', Format::rupiah($position['receivable'])),
            $line('Hutang ke supplier', Format::rupiah($position['payable'])),
            $line('Nilai stok (modal)', Format::rupiah($position['stock'])),
        ]],
    ] as [$title, $icon, $rows])
        <div class="{{ $card }} p-6">
            <h6 class="font-bold text-lg mb-4 flex items-center gap-2"><i class="{{ $icon }} text-slate-400"></i>{{ $title }}</h6>
            <dl class="m-0 text-sm">
                @foreach ($rows as $r)
                    <div class="flex items-center justify-between gap-4 py-2 {{ $r['strong'] ? 'border-t border-gray-200 font-bold text-base' : '' }}">
                        <dt class="{{ $r['strong'] ? 'text-slate-900' : 'text-slate-500' }}">{{ $r['label'] }}</dt>
                        <dd class="m-0 whitespace-nowrap {{ $r['strong'] ? '' : 'font-semibold' }} {{ $r['tone'] }}">{{ $r['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
            @if ($title === 'Posisi saat ini')
                <p class="text-xs text-slate-400 mt-3 mb-0">Per {{ now()->format('d/m/Y') }}, tidak tergantung periode.</p>
            @endif
        </div>
    @endforeach
</div>

{{-- Grafik --}}
<div class="{{ $card }} p-6 mb-6">
    <div class="flex items-center justify-between gap-3 mb-2">
        <h6 class="font-bold text-lg m-0">{{ $group === 'month' ? 'Per bulan' : 'Per hari' }}</h6>
        <span class="text-xs text-slate-400">Omzet, laba bersih, dan arus kas</span>
    </div>
    <div id="report-chart"></div>
</div>

{{-- Tabel per periode --}}
<div class="{{ $card }} mb-6 overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
        <h6 class="font-bold text-lg m-0">Rincian {{ $group === 'month' ? 'per bulan' : 'per hari' }}</h6>
        <span class="text-xs text-slate-400">{{ count($periods) }} {{ $group === 'month' ? 'bulan' : 'hari' }}</span>
    </div>
    <div class="overflow-x-auto max-h-[32rem]">
        <table class="w-full text-sm [&_td]:align-middle">
            <thead class="sticky top-0 z-10">
                <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                    <th class="text-start font-semibold py-3 ps-6 pe-4">{{ $group === 'month' ? 'Bulan' : 'Tanggal' }}</th>
                    @foreach (['Omzet', 'HPP', 'Laba kotor', 'Kerugian', 'Pengeluaran', 'Laba bersih', 'Uang masuk', 'Bayar pembelian', 'Arus kas'] as $h)
                        <th class="text-end font-semibold py-3 px-4 whitespace-nowrap {{ $loop->last ? 'pe-6' : '' }}">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($periods as $r)
                    @php $empty = ! array_filter(\Illuminate\Support\Arr::except($r, ['key', 'label'])); @endphp
                    <tr class="border-t border-gray-100 hover:bg-gray-50/60 {{ $empty ? 'text-slate-300' : '' }}">
                        <td class="py-3 ps-6 pe-4 whitespace-nowrap font-semibold {{ $empty ? '' : 'text-slate-700' }}">{{ $r['label'] }}</td>
                        @foreach (['revenue', 'cogs', 'gross_profit', 'losses', 'expenses', 'net_profit', 'cash_in', 'purchases_paid', 'cash_flow'] as $k)
                            <td class="py-3 px-4 text-end whitespace-nowrap {{ $loop->last ? 'pe-6' : '' }} {{ in_array($k, ['net_profit', 'cash_flow'], true) && ! $empty ? 'font-semibold '.($r[$k] < 0 ? 'text-rose-600' : 'text-slate-900') : '' }}">{{ $r[$k] ? $signed($r[$k]) : '-' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-gray-200 bg-gray-50 font-bold">
                    <td class="py-3 ps-6 pe-4">Total</td>
                    @foreach (['revenue', 'cogs', 'gross_profit', 'losses', 'expenses', 'net_profit', 'cash_in', 'purchases_paid', 'cash_flow'] as $k)
                        <td class="py-3 px-4 text-end whitespace-nowrap {{ $loop->last ? 'pe-6' : '' }} {{ $s[$k] < 0 ? 'text-rose-600' : '' }}">{{ $signed($s[$k]) }}</td>
                    @endforeach
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<div class="grid xl:grid-cols-3 gap-6 items-start">
    {{-- Per produk --}}
    <div class="{{ $card }} xl:col-span-2 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100"><h6 class="font-bold text-lg m-0">Penjualan per produk</h6></div>
        @if ($products->isEmpty())
            <p class="text-center text-slate-400 py-10 m-0">Belum ada penjualan di periode ini.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm [&_td]:align-middle">
                    <thead>
                        <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                            <th class="text-start font-semibold py-3 ps-6 pe-4">Produk</th>
                            <th class="text-end font-semibold py-3 px-4">Terjual</th>
                            <th class="text-end font-semibold py-3 px-4">Omzet</th>
                            <th class="text-end font-semibold py-3 px-4">HPP</th>
                            <th class="text-end font-semibold py-3 pe-6 ps-4">Laba kotor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $p)
                            @php $pm = $p['revenue'] > 0 ? round($p['profit'] / $p['revenue'] * 100, 1) : 0; @endphp
                            <tr class="border-t border-gray-100">
                                <td class="py-3 ps-6 pe-4 font-semibold">{{ $p['product']->name }}</td>
                                <td class="py-3 px-4 text-end whitespace-nowrap">{{ $p['product']->format($p['units']) }}</td>
                                <td class="py-3 px-4 text-end whitespace-nowrap">{{ Format::rupiah($p['revenue']) }}</td>
                                <td class="py-3 px-4 text-end whitespace-nowrap text-slate-500">{{ Format::rupiah($p['cogs']) }}</td>
                                <td class="py-3 pe-6 ps-4 text-end whitespace-nowrap font-semibold {{ $p['profit'] < 0 ? 'text-rose-600' : '' }}">{{ $signed($p['profit']) }} <span class="text-xs font-normal text-slate-400">{{ $pm }}%</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Pengeluaran per kategori --}}
    <div class="{{ $card }} p-6">
        <div class="flex items-center justify-between gap-3 mb-4">
            <h6 class="font-bold text-lg m-0">Pengeluaran per kategori</h6>
            @can('expenses.view')
                <a href="{{ route('expenses.index', ['from' => $from, 'to' => $to]) }}" class="text-sm font-semibold text-primary hover:underline">Lihat</a>
            @endcan
        </div>
        @forelse ($categories as $c)
            @php $pct = $s['expenses'] > 0 ? round($c['amount'] / $s['expenses'] * 100) : 0; @endphp
            <div class="mb-3">
                <div class="flex items-center justify-between gap-3 text-sm">
                    <span class="font-semibold truncate">{{ $c['category'] }} <span class="text-xs font-normal text-slate-400">{{ $c['count'] }}x</span></span>
                    <span class="whitespace-nowrap">{{ Format::rupiah($c['amount']) }}</span>
                </div>
                <div class="mt-1.5 h-1.5 rounded-full bg-gray-100 overflow-hidden"><div class="h-full rounded-full bg-rose-500" style="width: {{ $pct }}%"></div></div>
            </div>
        @empty
            <p class="text-sm text-slate-400 m-0">Tidak ada pengeluaran di periode ini.</p>
        @endforelse
    </div>

    {{-- Pelanggan teratas --}}
    <div class="{{ $card }} xl:col-span-3 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100"><h6 class="font-bold text-lg m-0">Pelanggan teratas</h6></div>
        @if ($customers->isEmpty())
            <p class="text-center text-slate-400 py-10 m-0">Belum ada penjualan di periode ini.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm [&_td]:align-middle">
                    <thead>
                        <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                            <th class="text-start font-semibold py-3 ps-6 pe-4 w-10">#</th>
                            <th class="text-start font-semibold py-3 px-4">Pelanggan</th>
                            <th class="text-end font-semibold py-3 px-4">Nota</th>
                            <th class="text-end font-semibold py-3 px-4">Total belanja</th>
                            <th class="text-start font-semibold py-3 px-4 w-1/4">Porsi omzet</th>
                            <th class="text-end font-semibold py-3 pe-6 ps-4">Belum dibayar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($customers as $i => $c)
                            @php $pct = $s['revenue'] > 0 ? round($c['revenue'] / $s['revenue'] * 100, 1) : 0; @endphp
                            <tr class="border-t border-gray-100">
                                <td class="py-3 ps-6 pe-4 text-slate-400">{{ $i + 1 }}</td>
                                <td class="py-3 px-4"><a href="{{ route('master.customers.show', $c['customer']->id) }}" class="font-semibold hover:text-primary">{{ $c['customer']->name }}</a></td>
                                <td class="py-3 px-4 text-end">{{ $c['count'] }}</td>
                                <td class="py-3 px-4 text-end whitespace-nowrap font-semibold">{{ Format::rupiah($c['revenue']) }}</td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-2">
                                        <div class="h-1.5 flex-1 rounded-full bg-gray-100 overflow-hidden"><div class="h-full rounded-full bg-primary" style="width: {{ $pct }}%"></div></div>
                                        <span class="text-xs text-slate-400 w-12 text-end">{{ $pct }}%</span>
                                    </div>
                                </td>
                                <td class="py-3 pe-6 ps-4 text-end whitespace-nowrap {{ $c['receivable'] > 0 ? 'text-rose-600 font-semibold' : 'text-slate-400' }}">{{ $c['receivable'] > 0 ? Format::rupiah($c['receivable']) : 'Lunas' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/libs/apexcharts/apexcharts.min.js') }}"></script>
<script>
    (() => {
        const rupiah = (v) => (v < 0 ? '-' : '') + 'Rp' + Math.abs(Math.round(v)).toLocaleString('id-ID');
        const compact = (v) => {
            const a = Math.abs(v);
            const s = a >= 1e9 ? (a / 1e9).toFixed(1) + 'M' : a >= 1e6 ? (a / 1e6).toFixed(1) + 'jt' : a >= 1e3 ? Math.round(a / 1e3) + 'rb' : Math.round(a);
            return (v < 0 ? '-' : '') + s;
        };
        new ApexCharts(document.querySelector('#report-chart'), {
            chart: { type: 'line', height: 320, toolbar: { show: false }, fontFamily: 'Nunito, sans-serif', zoom: { enabled: false } },
            series: [
                { name: 'Omzet', type: 'column', data: @json(array_column($periods, 'revenue')) },
                { name: 'Laba bersih', type: 'line', data: @json(array_column($periods, 'net_profit')) },
                { name: 'Arus kas', type: 'line', data: @json(array_column($periods, 'cash_flow')) },
            ],
            xaxis: {
                categories: @json(array_map(fn ($r) => $group === 'month' ? \Illuminate\Support\Carbon::parse($r['key'].'-01')->translatedFormat('M y') : \Illuminate\Support\Carbon::parse($r['key'])->format('d/m'), $periods)),
                axisBorder: { show: false }, axisTicks: { show: false }, labels: { style: { colors: '#94a3b8' }, rotate: -45, hideOverlappingLabels: true },
            },
            yaxis: { labels: { formatter: compact, style: { colors: '#94a3b8' } } },
            colors: ['#c7d2fe', '#10b981', '#f59e0b'],
            stroke: { width: [0, 3, 2], curve: 'straight', dashArray: [0, 0, 4] },
            plotOptions: { bar: { columnWidth: '55%', borderRadius: 3 } },
            markers: { size: 0, hover: { size: 5 } },
            dataLabels: { enabled: false },
            grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
            legend: { position: 'top', horizontalAlign: 'right', markers: { shape: 'circle' } },
            tooltip: { shared: true, intersect: false, y: { formatter: rupiah } },
        }).render();
    })();
</script>
@endpush
