<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Batch;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Support\Format;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    /**
     * Catat pembelian dari supplier. Tiap baris menjadi satu batch stok.
     *
     * @param  array{supplier_id:int, purchased_at:string, invoice_no?:?string, note?:?string}  $header
     * @param  array<int, array{product_id:int, packs?:int, loose_units?:int, price_per_pack:int, suggested_price_per_pack?:?int, units_per_pack?:int}>  $lines
     */
    public function record(array $header, array $lines): Purchase
    {
        if ($lines === []) {
            throw new BusinessRuleException('Pembelian harus punya minimal satu baris.');
        }

        $header = $this->terms($header);

        return DB::transaction(function () use ($header, $lines) {
            $purchase = Purchase::create($header);

            foreach ($lines as $line) {
                $this->createBatch($line, $header['purchased_at'], $purchase->id);
            }

            $purchase->update(['total' => (int) $purchase->batches()->sum('total_cost')]);
            $this->syncPaid($purchase);

            return $purchase;
        });
    }

    /** Pembelian boleh diubah barangnya hanya selama tidak ada batch yang terjual atau disesuaikan. */
    public function isUntouched(Purchase $purchase): bool
    {
        return $purchase->batches->every(fn (Batch $b) => $b->qty_remaining === $b->qty_in);
    }

    /**
     * Ubah pembelian. Info nota (supplier, tanggal, nomor, catatan) selalu bisa diubah.
     * Barang hanya bisa diubah selama stoknya belum tersentuh; `$lines = null` berarti barang tidak diubah.
     * Baris dengan `batch_id` memperbarui batch itu di tempat, baris tanpa `batch_id` menjadi batch baru,
     * dan batch yang tidak ada lagi di daftar dihapus (hanya jika belum punya riwayat penjualan atau penyesuaian).
     *
     * @param  array<int, array<string,mixed>>|null  $lines
     */
    public function update(Purchase $purchase, array $header, ?array $lines): Purchase
    {
        if ($lines !== null && $lines === []) {
            throw new BusinessRuleException('Pembelian harus punya minimal satu baris.');
        }

        $header = $this->terms($header);

        return DB::transaction(function () use ($purchase, $header, $lines) {
            $purchase = Purchase::lockForUpdate()->findOrFail($purchase->id);

            if ($purchase->voided_at) {
                throw new BusinessRuleException('Pembelian yang sudah dibatalkan tidak bisa diubah.');
            }

            if ($purchase->isCredit() && $header['payment_method'] !== 'credit' && $this->activePaid($purchase) > 0) {
                throw new BusinessRuleException('Pembelian ini sudah punya pembayaran cicilan. Batalkan pembayarannya dulu sebelum mengubah cara bayar.');
            }

            $batches = $purchase->batches()->lockForUpdate()->get()->keyBy('id');
            $purchase->update($header);

            if ($lines === null) {
                $purchase->batches()->update(['received_at' => $header['purchased_at']]);
                $this->syncPaid($purchase);

                return $purchase;
            }

            if (! $this->isUntouched($purchase->setRelation('batches', $batches->values()))) {
                throw new BusinessRuleException('Stok dari pembelian ini sudah terpakai, barangnya tidak bisa diubah. Gunakan penyesuaian stok untuk koreksi.');
            }

            $keep = [];
            foreach ($lines as $line) {
                $batch = isset($line['batch_id']) && $line['batch_id'] !== '' ? $batches->get((int) $line['batch_id']) : null;

                if (isset($line['batch_id']) && $line['batch_id'] !== '' && ! $batch) {
                    throw new BusinessRuleException('Baris barang tidak cocok dengan pembelian ini. Muat ulang halaman.');
                }

                if ($batch) {
                    // Isi per kemasan lama dipertahankan selama produknya sama.
                    if ((int) $line['product_id'] === $batch->product_id) {
                        $line['units_per_pack'] = $batch->units_per_pack;
                    }
                    $batch->update($this->batchAttributes($line, $header['purchased_at']));
                    $keep[] = $batch->id;
                } else {
                    $keep[] = $this->createBatch($line, $header['purchased_at'], $purchase->id)->id;
                }
            }

            foreach ($batches->except($keep) as $gone) {
                if ($gone->saleItems()->exists() || $gone->adjustments()->exists()) {
                    throw new BusinessRuleException('Barang ini sudah punya riwayat penjualan atau penyesuaian, tidak bisa dihapus dari pembelian.');
                }
                $gone->delete();
            }

            $purchase->update(['total' => (int) $purchase->batches()->sum('total_cost')]);
            $this->syncPaid($purchase);

            return $purchase;
        });
    }

    /**
     * Bayar hutang pembelian kredit, sebagian (cicilan) atau lunas.
     */
    public function pay(Purchase $purchase, int $amount, string $method, string $date, ?string $note = null): PurchasePayment
    {
        return DB::transaction(function () use ($purchase, $amount, $method, $date, $note) {
            $purchase = Purchase::lockForUpdate()->findOrFail($purchase->id);

            if ($purchase->voided_at) {
                throw new BusinessRuleException('Pembelian ini sudah dibatalkan.');
            }

            if (! $purchase->isCredit()) {
                throw new BusinessRuleException('Pembelian ini dibayar saat membeli, tidak ada hutang.');
            }

            if ($amount < 1) {
                throw new BusinessRuleException('Jumlah pembayaran harus lebih dari nol.');
            }

            if ($amount > $purchase->remaining()) {
                throw new BusinessRuleException('Pembayaran melebihi sisa hutang ('.Format::rupiah($purchase->remaining()).').');
            }

            $payment = $purchase->payments()->create(['paid_at' => $date, 'amount' => $amount, 'method' => $method, 'note' => $note]);
            $this->syncPaid($purchase);

            return $payment;
        });
    }

    /** Batalkan satu pembayaran hutang, sisa hutangnya kembali. */
    public function voidPayment(PurchasePayment $payment, string $reason): void
    {
        DB::transaction(function () use ($payment, $reason) {
            $payment = PurchasePayment::lockForUpdate()->findOrFail($payment->id);

            if ($payment->voided_at) {
                throw new BusinessRuleException('Pembayaran ini sudah dibatalkan.');
            }

            $payment->update(['voided_at' => now(), 'void_reason' => $reason]);
            $this->syncPaid(Purchase::lockForUpdate()->findOrFail($payment->purchase_id));
        });
    }

    /** Stok yang sudah ada di gudang saat sistem mulai dipakai. Tidak dihitung sebagai pembelian. */
    public function openingBalance(array $line, string $date): Batch
    {
        return $this->createBatch($line, $date, null);
    }

    /** Batalkan pembelian, hanya jika stoknya belum tersentuh. */
    public function void(Purchase $purchase, string $reason): void
    {
        DB::transaction(function () use ($purchase, $reason) {
            $purchase = Purchase::lockForUpdate()->findOrFail($purchase->id);

            if ($purchase->voided_at) {
                throw new BusinessRuleException('Pembelian ini sudah dibatalkan.');
            }

            if ($this->activePaid($purchase) > 0 && $purchase->isCredit()) {
                throw new BusinessRuleException('Pembelian ini sudah punya pembayaran cicilan. Batalkan pembayarannya dulu.');
            }

            $batches = $purchase->batches()->lockForUpdate()->get();

            foreach ($batches as $batch) {
                // Baris penjualan dari nota yang sudah batal tidak menghalangi, karena stoknya sudah kembali.
                if ($batch->qty_remaining !== $batch->qty_in) {
                    throw new BusinessRuleException('Stok dari pembelian ini sudah terpakai, tidak bisa dibatalkan.');
                }
            }

            // Batch dikosongkan, bukan dihapus, supaya riwayat tetap ada.
            foreach ($batches as $batch) {
                $batch->update(['qty_remaining' => 0, 'cost_remaining' => 0]);
            }

            $purchase->update(['voided_at' => now(), 'void_reason' => $reason]);
        });
    }

    /** Cara bayar dan jatuh tempo: hanya kredit yang punya jatuh tempo. */
    private function terms(array $header): array
    {
        $header['payment_method'] = $header['payment_method'] ?? 'cash';

        if (! in_array($header['payment_method'], ['cash', 'transfer', 'credit'], true)) {
            throw new BusinessRuleException('Cara pembayaran tidak dikenal.');
        }

        $header['due_at'] = $header['payment_method'] === 'credit'
            ? ($header['due_at'] ?? Carbon::parse($header['purchased_at'])->addDays(config('telur.default_due_days'))->toDateString())
            : null;

        return $header;
    }

    private function activePaid(Purchase $purchase): int
    {
        return (int) $purchase->payments()->whereNull('voided_at')->sum('amount');
    }

    /** Tunai/transfer langsung lunas. Kredit: jumlah cicilan aktif, tidak boleh melebihi total. */
    private function syncPaid(Purchase $purchase): void
    {
        $paid = $purchase->isCredit() ? $this->activePaid($purchase) : $purchase->total;

        if ($paid > $purchase->total) {
            throw new BusinessRuleException('Total pembelian tidak boleh lebih kecil dari yang sudah dibayar ('.Format::rupiah($paid).').');
        }

        $purchase->update(['paid_amount' => $paid]);
    }

    private function createBatch(array $line, string $date, ?int $purchaseId): Batch
    {
        return Batch::create($this->batchAttributes($line, $date) + ['purchase_id' => $purchaseId]);
    }

    /** @return array<string,mixed> */
    private function batchAttributes(array $line, string $date): array
    {
        // Isi per kemasan dicatat di batch, jadi riwayat tidak berubah kalau pengaturan produk diganti.
        $perPack = (int) ($line['units_per_pack'] ?? Product::findOrFail($line['product_id'])->units_per_pack);
        $packs = (int) ($line['packs'] ?? 0);
        $loose = (int) ($line['loose_units'] ?? 0);
        $price = (int) $line['price_per_pack'];
        $qty = $packs * $perPack + $loose;

        if ($perPack < 1 || $packs < 0 || $loose < 0 || $qty <= 0) {
            throw new BusinessRuleException('Jumlah barang harus lebih dari nol.');
        }

        if ($price < 0) {
            throw new BusinessRuleException('Harga beli tidak boleh negatif.');
        }

        $cost = (int) round($qty * $price / $perPack);

        return [
            'product_id' => $line['product_id'],
            'received_at' => $date,
            'units_per_pack' => $perPack,
            'qty_in' => $qty,
            'qty_remaining' => $qty,
            'price_per_pack' => $price,
            'total_cost' => $cost,
            'cost_remaining' => $cost,
            'suggested_price_per_pack' => $line['suggested_price_per_pack'] ?? null,
        ];
    }
}
