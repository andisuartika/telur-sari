<?php

namespace App\Support;

use App\Enums\SaleStatus;
use App\Models\Batch;
use App\Models\Product;
use App\Models\SaleItem;
use App\Models\StockAdjustment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Kartu stok satu produk (atau satu batch): semua gerak masuk/keluar berurutan tanggal
 * dengan saldo berjalan, dalam satuan dasar. Hanya membaca, tidak mengubah stok.
 * Pembelian dan nota yang dibatalkan tidak ikut, karena stoknya sudah dikembalikan.
 */
class StockLedger
{
    /**
     * @return Collection<int, array{date:string, type:string, label:string, detail:?string, url:?string, batch:Batch, in:int, out:int, balance:int}>
     */
    public static function entries(Product $product, ?int $batchId = null): Collection
    {
        $batches = Batch::with('purchase.supplier')
            ->where('product_id', $product->id)
            ->when($batchId, fn (Builder $q) => $q->whereKey($batchId))
            ->where(fn (Builder $q) => $q->whereNull('purchase_id')->orWhereHas('purchase', fn (Builder $p) => $p->whereNull('voided_at')))
            ->get()->keyBy('id');

        $rows = collect();

        foreach ($batches as $b) {
            $rows->push([
                'date' => $b->received_at->toDateString(),
                'order' => 0,
                'id' => $b->id,
                'type' => $b->purchase ? 'purchase' : 'opening',
                'label' => $b->purchase ? 'Pembelian dari '.($b->purchase->supplier?->name ?? '-') : 'Saldo awal',
                'detail' => $b->purchase?->invoice_no,
                'url' => $b->purchase ? route('purchases.show', $b->purchase_id) : null,
                'batch' => $b,
                'in' => $b->qty_in,
                'out' => 0,
            ]);
        }

        $items = SaleItem::with('sale.customer')
            ->whereIn('batch_id', $batches->keys())
            ->whereHas('sale', fn (Builder $q) => $q->where('status', '!=', SaleStatus::Void->value))
            ->get();

        foreach ($items as $it) {
            $rows->push([
                'date' => $it->sale->sold_at->toDateString(),
                'order' => 1,
                'id' => $it->id,
                'type' => 'sale',
                'label' => 'Penjualan ke '.$it->sale->customer->name,
                'detail' => $it->sale->number,
                'url' => route('sales.show', $it->sale_id),
                'batch' => $batches[$it->batch_id],
                'in' => 0,
                'out' => $it->total_units,
            ]);
        }

        foreach (StockAdjustment::whereIn('batch_id', $batches->keys())->get() as $a) {
            $rows->push([
                'date' => $a->adjusted_at->toDateString(),
                'order' => 2,
                'id' => $a->id,
                'type' => 'adjustment',
                'label' => $a->reason->label(),
                'detail' => $a->note,
                'url' => null,
                'batch' => $batches[$a->batch_id],
                'in' => max(0, $a->qty),
                'out' => max(0, -$a->qty),
            ]);
        }

        // Dalam satu hari: barang masuk dulu, lalu penjualan, lalu penyesuaian.
        $balance = 0;

        return $rows->sortBy([['date', 'asc'], ['order', 'asc'], ['id', 'asc']])->values()
            ->map(function (array $row) use (&$balance) {
                $balance += $row['in'] - $row['out'];

                return $row + ['balance' => $balance];
            });
    }
}
