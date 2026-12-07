<?php

namespace App\Services;

use App\Enums\SaleStatus;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockAdjustment;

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
        $expenses = (int) $between(Expense::query(), 'spent_at')->sum('amount');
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
}
