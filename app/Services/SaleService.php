<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Enums\SaleUnit;
use App\Enums\TrayType;
use App\Exceptions\BusinessRuleException;
use App\Models\Batch;
use App\Models\Sale;
use App\Models\TrayMovement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SaleService
{
    public function __construct(
        private StockService $stock,
        private PaymentService $payments,
    ) {}

    /**
     * Catat penjualan. Pemilik memilih sendiri batch di tiap baris.
     *
     * @param  array{customer_id:int, sold_at:string, due_at?:?string, note?:?string}  $header
     * @param  array<int, array{batch_id:int, quantity:int, unit:SaleUnit, unit_price:int, subtotal?:?int}>  $lines
     *                                                                                                               subtotal diisi jika harga disepakati borongan.
     * @param  array{amount:int, method:PaymentMethod}|null  $payment  Uang yang diterima saat itu (lunas atau DP).
     * @param  array<int, array{type:TrayType, qty_out?:int, qty_in?:int}>  $trays
     */
    public function record(array $header, array $lines, ?array $payment = null, array $trays = []): Sale
    {
        if ($lines === []) {
            throw new BusinessRuleException('Penjualan harus punya minimal satu baris.');
        }

        return DB::transaction(function () use ($header, $lines, $payment, $trays) {
            $header['due_at'] ??= Carbon::parse($header['sold_at'])
                ->addDays(config('telur.default_due_days'))
                ->toDateString();

            $sale = Sale::create($header + ['status' => SaleStatus::Unpaid]);
            $total = 0;

            foreach ($lines as $line) {
                $batch = Batch::lockForUpdate()->findOrFail($line['batch_id']);
                $unit = $line['unit'];
                $quantity = (int) $line['quantity'];
                $unitPrice = (int) $line['unit_price'];
                $units = $unit === SaleUnit::Pack ? $quantity * $batch->units_per_pack : $quantity;
                $subtotal = (int) ($line['subtotal'] ?? $quantity * $unitPrice);

                if ($unitPrice < 0 || $subtotal < 0) {
                    throw new BusinessRuleException('Harga jual tidak boleh negatif.');
                }

                $sale->items()->create([
                    'batch_id' => $batch->id,
                    'product_id' => $batch->product_id,
                    'quantity' => $quantity,
                    'unit' => $unit,
                    'units_per_pack' => $batch->units_per_pack,
                    'total_units' => $units,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                    'cost' => $this->stock->take($batch, $units),
                ]);

                $total += $subtotal;
            }

            $sale->update([
                'number' => sprintf('TS-%s-%04d', $sale->sold_at->format('ymd'), $sale->id),
                'total' => $total,
            ]);

            if ($payment && $payment['amount'] > 0) {
                $this->payments->receive(
                    customerId: $sale->customer_id,
                    amount: $payment['amount'],
                    method: $payment['method'],
                    date: $header['sold_at'],
                    allocations: [$sale->id => $payment['amount']],
                );
            }

            $sale->refresh()->refreshPayment();

            foreach ($trays as $tray) {
                if (($tray['qty_out'] ?? 0) === 0 && ($tray['qty_in'] ?? 0) === 0) {
                    continue;
                }

                TrayMovement::create([
                    'customer_id' => $sale->customer_id,
                    'sale_id' => $sale->id,
                    'moved_at' => $header['sold_at'],
                    'tray_type' => $tray['type'],
                    'qty_out' => $tray['qty_out'] ?? 0,
                    'qty_in' => $tray['qty_in'] ?? 0,
                ]);
            }

            return $sale->refresh();
        });
    }

    /** Batalkan nota: stok dan krat dikembalikan. Pembayarannya harus dibatalkan dulu. */
    public function void(Sale $sale, string $reason): void
    {
        DB::transaction(function () use ($sale, $reason) {
            $sale = Sale::lockForUpdate()->findOrFail($sale->id);

            if ($sale->status === SaleStatus::Void) {
                throw new BusinessRuleException('Nota ini sudah dibatalkan.');
            }

            if ($sale->paid_amount > 0) {
                throw new BusinessRuleException('Batalkan dulu pembayaran untuk nota ini.');
            }

            foreach ($sale->items as $item) {
                $batch = Batch::lockForUpdate()->findOrFail($item->batch_id);
                $this->stock->putBack($batch, $item->total_units, $item->cost);
            }

            TrayMovement::where('sale_id', $sale->id)->delete();

            $sale->update([
                'status' => SaleStatus::Void,
                'voided_at' => now(),
                'void_reason' => $reason,
            ]);
        });
    }
}
