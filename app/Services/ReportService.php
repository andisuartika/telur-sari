<?php

namespace App\Services;

use App\Enums\SaleStatus;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockAdjustment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * Ringkasan satu periode (tanggal Y-m-d, inklusif).
     * Laba dihitung dari penjualan, arus kas dari uang yang benar-benar diterima.
     *
     * @return array<string,int>
     */
    public function summary(string $from, string $to): array
    {
        $between = fn ($query, string $column) => $query->whereDate($column, '>=', $from)->whereDate($column, '<=', $to);

        $sales = $between(Sale::where('status', '!=', SaleStatus::Void->value), 'sold_at');

        $revenue = (int) (clone $sales)->sum('total');
        $cogs = (int) SaleItem::whereIn('sale_id', (clone $sales)->select('id'))->sum('cost');
        // Penyesuaian bernilai negatif = kerugian, jadi tandanya dibalik.
        $losses = -(int) $between(StockAdjustment::query(), 'adjusted_at')->sum('cost');
        $expenses = (int) $between(Expense::active(), 'spent_at')->sum('amount');
        $purchases = (int) $between(Purchase::whereNull('voided_at'), 'purchased_at')->sum('total');
        // Uang keluar untuk pembelian: yang dibayar saat beli (tunai/transfer) ditambah cicilan hutang yang dibayar di periode ini.
        $purchasesPaid = (int) $between(Purchase::whereNull('voided_at')->where('payment_method', '!=', 'credit'), 'purchased_at')->sum('total')
            + (int) $between(PurchasePayment::whereNull('voided_at'), 'paid_at')->sum('amount');
        $cashIn = (int) $between(Payment::whereNull('voided_at'), 'paid_at')->sum('amount');

        return [
            'revenue' => $revenue,
            'cogs' => $cogs,
            'gross_profit' => $revenue - $cogs,
            'losses' => $losses,
            'expenses' => $expenses,
            'net_profit' => $revenue - $cogs - $losses - $expenses,
            'purchases' => $purchases,
            'cash_in' => $cashIn,
            'purchases_paid' => $purchasesPaid,
            'cash_flow' => $cashIn - $purchasesPaid - $expenses,
        ];
    }

    /**
     * Angka per hari atau per bulan dalam periode, termasuk hari/bulan tanpa transaksi (nol).
     *
     * @return list<array{key:string, revenue:int, cogs:int, gross_profit:int, losses:int, expenses:int, net_profit:int, cash_in:int, purchases_paid:int, cash_flow:int}>
     */
    public function periods(string $from, string $to, string $group = 'day'): array
    {
        $keyOf = fn ($date) => substr((string) $date, 0, $group === 'month' ? 7 : 10);
        $between = fn ($query, string $column) => $query->whereDate($column, '>=', $from)->whereDate($column, '<=', $to);

        // Jumlahkan kolom per tanggal, lalu kelompokkan ke hari/bulan di PHP (sama di MySQL dan SQLite).
        $sum = function ($query, string $dateColumn, string $expr) use ($between, $keyOf): array {
            $out = [];
            foreach ($between($query, $dateColumn)->selectRaw("{$dateColumn} as d, sum({$expr}) as v")->groupBy($dateColumn)->get() as $row) {
                $key = $keyOf($row->d);
                $out[$key] = ($out[$key] ?? 0) + (int) $row->v;
            }

            return $out;
        };

        $live = fn () => Sale::where('status', '!=', SaleStatus::Void->value);
        $revenue = $sum($live(), 'sold_at', 'total');
        $cogs = $sum(SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')->where('sales.status', '!=', SaleStatus::Void->value), 'sales.sold_at', 'sale_items.cost');
        $losses = array_map(fn ($v) => -$v, $sum(StockAdjustment::query(), 'adjusted_at', 'cost'));
        $expenses = $sum(Expense::active(), 'spent_at', 'amount');
        $cashIn = $sum(Payment::whereNull('voided_at'), 'paid_at', 'amount');
        $paidAtPurchase = $sum(Purchase::whereNull('voided_at')->where('payment_method', '!=', 'credit'), 'purchased_at', 'total');
        $installments = $sum(PurchasePayment::whereNull('voided_at'), 'paid_at', 'amount');

        $rows = [];
        $cursor = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->startOfDay();

        if ($group === 'month') {
            $cursor->startOfMonth();
        }

        while ($cursor <= $end) {
            $key = $keyOf($cursor->toDateString());
            $r = [
                'key' => $key,
                'revenue' => $revenue[$key] ?? 0,
                'cogs' => $cogs[$key] ?? 0,
                'losses' => $losses[$key] ?? 0,
                'expenses' => $expenses[$key] ?? 0,
                'cash_in' => $cashIn[$key] ?? 0,
                'purchases_paid' => ($paidAtPurchase[$key] ?? 0) + ($installments[$key] ?? 0),
            ];
            $r['gross_profit'] = $r['revenue'] - $r['cogs'];
            $r['net_profit'] = $r['gross_profit'] - $r['losses'] - $r['expenses'];
            $r['cash_flow'] = $r['cash_in'] - $r['purchases_paid'] - $r['expenses'];
            $rows[] = $r;

            $group === 'month' ? $cursor->addMonth() : $cursor->addDay();
        }

        return $rows;
    }

    /**
     * Penjualan per produk: jumlah (satuan dasar), omzet, HPP, laba.
     *
     * @return Collection<int, array{product:Product, units:int, revenue:int, cogs:int, profit:int}>
     */
    public function byProduct(string $from, string $to): Collection
    {
        $rows = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', '!=', SaleStatus::Void->value)
            ->whereDate('sales.sold_at', '>=', $from)->whereDate('sales.sold_at', '<=', $to)
            ->groupBy('sale_items.product_id')
            ->selectRaw('sale_items.product_id, sum(sale_items.total_units) as units, sum(sale_items.subtotal) as revenue, sum(sale_items.cost) as cogs')
            ->get();
        $products = Product::whereIn('id', $rows->pluck('product_id'))->get()->keyBy('id');

        return $rows->map(fn ($r) => [
            'product' => $products[$r->product_id],
            'units' => (int) $r->units,
            'revenue' => (int) $r->revenue,
            'cogs' => (int) $r->cogs,
            'profit' => (int) $r->revenue - (int) $r->cogs,
        ])->sortByDesc('revenue')->values();
    }

    /**
     * Pelanggan dengan belanja terbesar di periode, beserta sisa tagihan nota periode itu.
     *
     * @return Collection<int, array{customer:Customer, count:int, revenue:int, receivable:int}>
     */
    public function byCustomer(string $from, string $to, int $limit = 10): Collection
    {
        $rows = Sale::where('status', '!=', SaleStatus::Void->value)
            ->whereDate('sold_at', '>=', $from)->whereDate('sold_at', '<=', $to)
            ->groupBy('customer_id')
            ->selectRaw('customer_id, count(*) as cnt, sum(total) as revenue, sum(total - paid_amount) as receivable')
            ->orderByDesc('revenue')->limit($limit)->get();
        $customers = Customer::whereIn('id', $rows->pluck('customer_id'))->get()->keyBy('id');

        return $rows->map(fn ($r) => [
            'customer' => $customers[$r->customer_id],
            'count' => (int) $r->cnt,
            'revenue' => (int) $r->revenue,
            'receivable' => (int) $r->receivable,
        ])->values();
    }

    /** @return Collection<int, array{category:string, count:int, amount:int}> */
    public function expensesByCategory(string $from, string $to): Collection
    {
        return Expense::active()->whereDate('spent_at', '>=', $from)->whereDate('spent_at', '<=', $to)
            ->groupBy('category')->selectRaw('category, count(*) as cnt, sum(amount) as amount')
            ->orderByDesc('amount')->get()
            ->map(fn ($r) => ['category' => $r->category, 'count' => (int) $r->cnt, 'amount' => (int) $r->amount]);
    }
}
