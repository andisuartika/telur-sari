<?php

namespace App\Services;

use App\Enums\AdjustmentReason;
use App\Exceptions\BusinessRuleException;
use App\Models\Batch;
use App\Models\StockAdjustment;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Ambil satuan dasar dari batch dan kembalikan nilai modalnya.
     * Modal dibagi dari sisa modal, jadi saat batch habis tidak ada selisih rupiah.
     * Wajib dipanggil di dalam transaksi database dengan batch yang sudah dikunci.
     */
    public function take(Batch $batch, int $qty): int
    {
        if ($qty <= 0) {
            throw new BusinessRuleException('Jumlah harus lebih dari nol.');
        }

        if ($qty > $batch->qty_remaining) {
            throw new BusinessRuleException("Stok batch tidak cukup. Tersisa {$batch->product->format($batch->qty_remaining, $batch->units_per_pack)}.");
        }

        $cost = $qty === $batch->qty_remaining
            ? $batch->cost_remaining
            : (int) round($batch->cost_remaining * $qty / $batch->qty_remaining);

        $batch->update([
            'qty_remaining' => $batch->qty_remaining - $qty,
            'cost_remaining' => $batch->cost_remaining - $cost,
        ]);

        return $cost;
    }

    public function putBack(Batch $batch, int $qty, int $cost): void
    {
        $batch->update([
            'qty_remaining' => $batch->qty_remaining + $qty,
            'cost_remaining' => $batch->cost_remaining + $cost,
        ]);
    }

    /** Barang rusak/busuk (qty negatif) atau selisih hitung fisik (boleh positif). */
    public function adjust(Batch $batch, int $qty, AdjustmentReason $reason, string $date, ?string $note = null): StockAdjustment
    {
        if ($qty === 0) {
            throw new BusinessRuleException('Jumlah penyesuaian tidak boleh nol.');
        }

        if ($qty > 0 && $reason !== AdjustmentReason::Opname) {
            throw new BusinessRuleException('Penambahan stok hanya untuk selisih hitung fisik.');
        }

        return DB::transaction(function () use ($batch, $qty, $reason, $date, $note) {
            $batch = Batch::lockForUpdate()->findOrFail($batch->id);

            if ($batch->purchase?->voided_at) {
                throw new BusinessRuleException('Batch ini dari pembelian yang sudah dibatalkan.');
            }

            if ($date < $batch->received_at->toDateString()) {
                throw new BusinessRuleException('Tanggal penyesuaian sebelum batch ini masuk ('.$batch->received_at->format('d/m/Y').').');
            }

            if ($qty < 0) {
                $cost = -$this->take($batch, -$qty);
            } else {
                if ($batch->qty_remaining + $qty > $batch->qty_in) {
                    throw new BusinessRuleException('Stok batch tidak boleh melebihi jumlah masuknya.');
                }

                $cost = (int) round($batch->total_cost * $qty / $batch->qty_in);
                $this->putBack($batch, $qty, $cost);
            }

            return $batch->adjustments()->create([
                'adjusted_at' => $date,
                'qty' => $qty,
                'cost' => $cost,
                'reason' => $reason,
                'note' => $note,
            ]);
        });
    }
}
