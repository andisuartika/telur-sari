<?php

namespace App\Services;

use App\Enums\TrayType;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\TrayMovement;
use Illuminate\Support\Facades\DB;

/**
 * Krat yang dipinjamkan ke pelanggan. Kertas dipinjamkan (dibawa keluar, nanti kembali),
 * plastik ditukar (keluar dan kembali biasanya sama). Saldo di pelanggan tidak boleh minus.
 */
class TrayService
{
    /** Krat yang masih ada di pelanggan. */
    public function balance(int $customerId, TrayType $type): int
    {
        $rows = TrayMovement::where('customer_id', $customerId)->where('tray_type', $type->value);

        return (int) (clone $rows)->sum('qty_out') - (int) (clone $rows)->sum('qty_in');
    }

    /** Catat krat keluar/kembali. Dipanggil sendiri (di luar nota) atau dari SaleService. */
    public function record(int $customerId, TrayType $type, int $out, int $in, string $date, ?string $note = null, ?int $saleId = null): ?TrayMovement
    {
        if ($out < 0 || $in < 0) {
            throw new BusinessRuleException('Jumlah krat tidak boleh minus.');
        }

        if ($out === 0 && $in === 0) {
            return null;
        }

        return DB::transaction(function () use ($customerId, $type, $out, $in, $date, $note, $saleId) {
            // Kunci pelanggan supaya dua catatan krat bersamaan tidak membuat saldo minus.
            $customer = Customer::lockForUpdate()->findOrFail($customerId);
            $balance = $this->balance($customer->id, $type);

            if ($balance + $out - $in < 0) {
                throw new BusinessRuleException(sprintf(
                    '%s yang kembali (%d) lebih banyak dari yang ada di %s (%d). Periksa lagi, mungkin keluar dan kembali tertukar.',
                    $type->label(), $in, $customer->name, $balance + $out,
                ));
            }

            return TrayMovement::create([
                'customer_id' => $customer->id,
                'sale_id' => $saleId,
                'moved_at' => $date,
                'tray_type' => $type,
                'qty_out' => $out,
                'qty_in' => $in,
                'note' => $note,
            ]);
        });
    }
}
