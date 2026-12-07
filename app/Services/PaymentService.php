<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\Payment;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    /**
     * Terima uang dari pelanggan. Tanpa $allocations, uang dipakai melunasi nota terlama dulu.
     *
     * @param  array<int,int>|null  $allocations  [sale_id => nominal]
     */
    public function receive(int $customerId, int $amount, PaymentMethod $method, string $date, ?array $allocations = null, ?string $note = null): Payment
    {
        if ($amount <= 0) {
            throw new BusinessRuleException('Nominal pembayaran harus lebih dari nol.');
        }

        return DB::transaction(function () use ($customerId, $amount, $method, $date, $allocations, $note) {
            $sales = Sale::open()
                ->where('customer_id', $customerId)
                ->orderBy('sold_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($allocations === null) {
                $allocations = [];
                $left = $amount;

                foreach ($sales as $sale) {
                    $part = min($left, $sale->remaining());

                    if ($part > 0) {
                        $allocations[$sale->id] = $part;
                        $left -= $part;
                    }
                }
            }

            if (array_sum($allocations) !== $amount) {
                throw new BusinessRuleException('Nominal pembayaran tidak sama dengan tagihan yang dibayar (mungkin lebih bayar).');
            }

            $payment = Payment::create([
                'customer_id' => $customerId,
                'paid_at' => $date,
                'amount' => $amount,
                'method' => $method,
                'note' => $note,
            ]);

            foreach ($allocations as $saleId => $part) {
                $sale = $sales->get($saleId);

                if (! $sale || $part <= 0 || $part > $sale->remaining()) {
                    throw new BusinessRuleException('Pembayaran melebihi sisa tagihan atau nota tidak sesuai.');
                }

                $payment->allocations()->create(['sale_id' => $saleId, 'amount' => $part]);
                $sale->refreshPayment();
            }

            return $payment;
        });
    }

    public function void(Payment $payment, string $reason): void
    {
        DB::transaction(function () use ($payment, $reason) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);

            if ($payment->voided_at) {
                throw new BusinessRuleException('Pembayaran ini sudah dibatalkan.');
            }

            $payment->update(['voided_at' => now(), 'void_reason' => $reason]);

            foreach ($payment->allocations as $allocation) {
                Sale::lockForUpdate()->findOrFail($allocation->sale_id)->refreshPayment();
            }
        });
    }
}
