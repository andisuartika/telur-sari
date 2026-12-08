<?php

namespace App\Http\Controllers\Finance;

use App\Enums\SaleStatus;
use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Expense;
use App\Models\Purchase;
use App\Models\Sale;
use App\Services\ReportService;
use App\Support\XlsxWriter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Laporan laba rugi dan arus kas per periode, dengan export Excel dan versi cetak (PDF). */
class ReportController extends Controller
{
    public const PRESETS = [
        'today' => 'Hari ini',
        'week' => 'Minggu ini',
        'month' => 'Bulan ini',
        'last_month' => 'Bulan lalu',
        'year' => 'Tahun ini',
        'custom' => 'Pilih tanggal',
    ];

    public function __construct(private ReportService $reports) {}

    public function index(Request $request): View
    {
        return view('reports.index', $this->data($request) + ['presets' => self::PRESETS]);
    }

    public function print(Request $request): View
    {
        return view('reports.print', $this->data($request) + ['business' => config('telur.business')]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $d = $this->data($request, customersLimit: 1000);
        $s = $d['summary'];
        $periodText = $d['periodLabel'];

        $summary = [
            ['Laporan '.config('telur.business.name')],
            ['Periode', $periodText],
            [],
            ['Laba rugi', 'Rp'],
            ['Omzet penjualan', $s['revenue']],
            ['Harga pokok penjualan (HPP)', -$s['cogs']],
            ['Laba kotor', $s['gross_profit']],
            ['Kerugian stok (retak, busuk, selisih)', -$s['losses']],
            ['Pengeluaran operasional', -$s['expenses']],
            ['Laba bersih', $s['net_profit']],
            [],
            ['Arus kas', 'Rp'],
            ['Uang masuk dari pelanggan', $s['cash_in']],
            ['Pembayaran pembelian ke supplier', -$s['purchases_paid']],
            ['Pengeluaran operasional', -$s['expenses']],
            ['Arus kas bersih', $s['cash_flow']],
            [],
            ['Posisi per '.now()->format('d/m/Y'), 'Rp'],
            ['Piutang pelanggan', $d['position']['receivable']],
            ['Hutang ke supplier', $d['position']['payable']],
            ['Nilai stok (modal)', $d['position']['stock']],
            [],
            ['Nilai pembelian di periode', $s['purchases']],
        ];

        $periodRows = [[$d['group'] === 'month' ? 'Bulan' : 'Tanggal', 'Omzet', 'HPP', 'Laba kotor', 'Kerugian stok', 'Pengeluaran', 'Laba bersih', 'Uang masuk', 'Bayar pembelian', 'Arus kas']];
        foreach ($d['periods'] as $r) {
            $periodRows[] = [$r['label'], $r['revenue'], $r['cogs'], $r['gross_profit'], $r['losses'], $r['expenses'], $r['net_profit'], $r['cash_in'], $r['purchases_paid'], $r['cash_flow']];
        }
        $periodRows[] = ['Total', $s['revenue'], $s['cogs'], $s['gross_profit'], $s['losses'], $s['expenses'], $s['net_profit'], $s['cash_in'], $s['purchases_paid'], $s['cash_flow']];

        $productRows = [['Produk', 'Terjual (satuan dasar)', 'Satuan', 'Terjual', 'Omzet', 'HPP', 'Laba kotor', 'Margin %']];
        foreach ($d['products'] as $p) {
            $productRows[] = [$p['product']->name, $p['units'], $p['product']->unit, $p['product']->format($p['units']), $p['revenue'], $p['cogs'], $p['profit'], $p['revenue'] > 0 ? round($p['profit'] / $p['revenue'] * 100, 1) : 0];
        }

        $customerRows = [['Pelanggan', 'Jumlah nota', 'Total belanja', 'Sisa tagihan nota periode ini']];
        foreach ($d['customers'] as $c) {
            $customerRows[] = [$c['customer']->name, $c['count'], $c['revenue'], $c['receivable']];
        }

        $salesRows = [['Tanggal', 'Nomor nota', 'Pelanggan', 'Total', 'Dibayar', 'Sisa', 'Jatuh tempo', 'Status']];
        $statusLabel = ['paid' => 'Lunas', 'partial' => 'Dibayar sebagian', 'overdue' => 'Lewat tempo', 'unpaid' => 'Belum dibayar', 'voided' => 'Dibatalkan'];
        Sale::with('customer')->where('status', '!=', SaleStatus::Void->value)
            ->whereDate('sold_at', '>=', $d['from'])->whereDate('sold_at', '<=', $d['to'])
            ->orderBy('sold_at')->orderBy('id')->get()
            ->each(function (Sale $sale) use (&$salesRows, $statusLabel) {
                $salesRows[] = [$sale->sold_at->format('d/m/Y'), $sale->number, $sale->customer->name, $sale->total, $sale->paid_amount, $sale->remaining(), $sale->remaining() > 0 ? $sale->due_at?->format('d/m/Y') : null, $statusLabel[$sale->paymentStatus()]];
            });

        $expenseRows = [['Tanggal', 'Kategori', 'Keterangan', 'Cara bayar', 'Jumlah']];
        $expenses = Expense::active()->whereDate('spent_at', '>=', $d['from'])->whereDate('spent_at', '<=', $d['to'])->orderBy('spent_at')->orderBy('id')->get();
        foreach ($expenses as $e) {
            $expenseRows[] = [$e->spent_at->format('d/m/Y'), $e->category, $e->note, $e->method->label(), $e->amount];
        }
        $expenseRows[] = ['Total', null, null, null, (int) $expenses->sum('amount')];
        $expenseRows[] = [];
        $expenseRows[] = ['Per kategori', null, null, 'Jumlah catatan', 'Total'];
        $firstCategoryRow = count($expenseRows);
        foreach ($d['categories'] as $c) {
            $expenseRows[] = [$c['category'], null, null, $c['count'], $c['amount']];
        }

        $path = tempnam(sys_get_temp_dir(), 'laporan').'.xlsx';
        (new XlsxWriter)
            ->sheet('Ringkasan', $summary, [42, 18], [0, 3, 6, 9, 11, 15, 17])
            ->sheet($d['group'] === 'month' ? 'Per bulan' : 'Per hari', $periodRows, [16, 14, 14, 14, 14, 14, 14, 14, 16, 14], [0, count($periodRows) - 1])
            ->sheet('Per produk', $productRows, [28, 20, 10, 20, 16, 16, 16, 10], [0])
            ->sheet('Pelanggan', $customerRows, [30, 12, 16, 26], [0])
            ->sheet('Nota penjualan', $salesRows, [12, 18, 28, 14, 14, 14, 12, 18], [0])
            ->sheet('Pengeluaran', $expenseRows, [12, 24, 40, 12, 14], [0, count($expenses) + 1, $firstCategoryRow - 1])
            ->save($path);

        $name = 'laporan-'.str(config('telur.business.name'))->slug().'-'.$d['from'].'_'.$d['to'].'.xlsx';

        return response()->download($path, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
    }

    /** Periode dari pilihan cepat atau tanggal, lalu semua angka laporan. */
    private function data(Request $request, int $customersLimit = 10): array
    {
        $preset = $this->oneOf($request->query('preset'), array_keys(self::PRESETS), 'month');
        $from = $this->dateQuery($request->query('from'));
        $to = $this->dateQuery($request->query('to'));
        $today = today();

        if ($preset !== 'custom' || ! $from || ! $to) {
            [$from, $to] = match ($preset === 'custom' ? 'month' : $preset) {
                'today' => [$today->toDateString(), $today->toDateString()],
                'week' => [$today->copy()->startOfWeek()->toDateString(), $today->toDateString()],
                'last_month' => [$today->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(), $today->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()],
                'year' => [$today->copy()->startOfYear()->toDateString(), $today->toDateString()],
                default => [$today->copy()->startOfMonth()->toDateString(), $today->toDateString()],
            };
            $preset = $preset === 'custom' ? 'month' : $preset;
        }

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $days = Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1;
        $group = $this->oneOf($request->query('group'), ['day', 'month'], $days > 62 ? 'month' : 'day');

        $periods = array_map(fn ($r) => $r + [
            'label' => $group === 'month'
                ? Carbon::parse($r['key'].'-01')->translatedFormat('F Y')
                : Carbon::parse($r['key'])->translatedFormat('D, d/m/Y'),
        ], $this->reports->periods($from, $to, $group));

        $f = Carbon::parse($from);
        $t = Carbon::parse($to);

        return [
            'preset' => $preset,
            'from' => $from,
            'to' => $to,
            'group' => $group,
            'periodLabel' => $from === $to ? $f->translatedFormat('d F Y') : $f->translatedFormat('d F Y').' – '.$t->translatedFormat('d F Y'),
            'summary' => $this->reports->summary($from, $to),
            'periods' => $periods,
            'products' => $this->reports->byProduct($from, $to),
            'customers' => $this->reports->byCustomer($from, $to, $customersLimit),
            'categories' => $this->reports->expensesByCategory($from, $to),
            'position' => [
                'receivable' => (int) Sale::open()->sum(DB::raw('total - paid_amount')),
                'payable' => (int) Purchase::whereNull('voided_at')->where('payment_method', 'credit')->sum(DB::raw('total - paid_amount')),
                'stock' => (int) Batch::available()->where(fn (Builder $q) => $q->whereNull('purchase_id')->orWhereHas('purchase', fn (Builder $p) => $p->whereNull('voided_at')))->sum('cost_remaining'),
            ],
        ];
    }
}
