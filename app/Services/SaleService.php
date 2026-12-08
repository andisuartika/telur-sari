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
        private TrayService $trays,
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

            $sale->update([
                'number' => sprintf('TS-%s-%04d', $sale->sold_at->format('ymd'), $sale->id),
                'total' => $this->addLines($sale, $lines),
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
                $this->trays->record($sale->customer_id, $tray['type'], $tray['qty_out'] ?? 0, $tray['qty_in'] ?? 0, $header['sold_at'], null, $sale->id);
            }

            return $sale->refresh();
        });
    }

    /**
     * Ubah nota: stok baris lama dikembalikan lalu baris baru diambil lagi, krat nota dicatat ulang.
     * Nomor nota tetap. Pembayaran tidak diubah di sini: pelanggan hanya bisa diganti selama
     * belum ada pembayaran, dan total baru tidak boleh di bawah yang sudah dibayar.
     *
     * @param  array{customer_id:int, sold_at:string, due_at?:?string, note?:?string}  $header
     * @param  array<int, array{batch_id:int, quantity:int, unit:SaleUnit, unit_price:int, subtotal?:?int}>  $lines
     * @param  array<int, array{type:TrayType, qty_out?:int, qty_in?:int}>  $trays
     */
    public function update(Sale $sale, array $header, array $lines, array $trays = []): Sale
    {
        if ($lines === []) {
            throw new BusinessRuleException('Penjualan harus punya minimal satu baris.');
        }

        return DB::transaction(function () use ($sale, $header, $lines, $trays) {
            $sale = Sale::lockForUpdate()->findOrFail($sale->id);

            if ($sale->status === SaleStatus::Void) {
                throw new BusinessRuleException('Nota yang sudah dibatalkan tidak bisa diubah.');
            }

            if ($sale->paid_amount > 0 && (int) $header['customer_id'] !== $sale->customer_id) {
                throw new BusinessRuleException('Pelanggan tidak bisa diganti karena nota ini sudah dibayar. Batalkan dulu pembayarannya.');
            }

            if ($sale->paid_amount > 0 && Carbon::parse($header['sold_at'])->gt($this->firstPaymentDate($sale))) {
                throw new BusinessRuleException('Tanggal jual tidak boleh sesudah pembayaran pertama ('.$this->firstPaymentDate($sale)->format('d/m/Y').').');
            }

            // Kembalikan stok baris lama, baru ambil lagi sesuai baris baru.
            foreach ($sale->items as $item) {
                $this->stock->putBack(Batch::lockForUpdate()->findOrFail($item->batch_id), $item->total_units, $item->cost);
            }
            $sale->items()->delete();
            TrayMovement::where('sale_id', $sale->id)->delete();

            $sale->update($header + ['due_at' => $header['due_at'] ?? $sale->due_at]);
            $total = $this->addLines($sale, $lines);

            if ($total < $sale->paid_amount) {
                throw new BusinessRuleException('Total baru ('.$this->rp($total).') lebih kecil dari yang sudah dibayar ('.$this->rp($sale->paid_amount).'). Batalkan dulu pembayarannya.');
            }

            $sale->update(['total' => $total]);
            $sale->refresh()->refreshPayment();

            foreach ($trays as $tray) {
                $this->trays->record($sale->customer_id, $tray['type'], $tray['qty_out'] ?? 0, $tray['qty_in'] ?? 0, $header['sold_at'], null, $sale->id);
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

    /** Buat baris nota dan ambil stoknya. Mengembalikan total nota. */
    private function addLines(Sale $sale, array $lines): int
    {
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

        return $total;
    }

    private function firstPaymentDate(Sale $sale): Carbon
    {
        return Carbon::parse($sale->allocations()->join('payments', 'payments.id', '=', 'payment_allocations.payment_id')
            ->whereNull('payments.voided_at')->min('payments.paid_at'));
    }

    private function rp(int $n): string
    {
        return 'Rp'.number_format($n, 0, ',', '.');
    }
}
