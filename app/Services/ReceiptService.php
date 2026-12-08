<?php

namespace App\Services;

use App\Enums\SaleStatus;
use App\Enums\SaleUnit;
use App\Enums\TrayType;
use App\Models\Payment;
use App\Models\Sale;
use App\Support\ThermalReceipt;

/** Isi struk thermal untuk nota penjualan dan kwitansi pembayaran. */
class ReceiptService
{
    public function __construct(private TrayService $trays) {}

    public function sale(Sale $sale, int $paper = 58): ThermalReceipt
    {
        $sale->loadMissing(['customer', 'items.product', 'trayMovements']);
        $r = $this->header(new ThermalReceipt($paper));
        $voided = $sale->status === SaleStatus::Void;

        if ($voided) {
            $r->center('*** NOTA DIBATALKAN ***', bold: true);
        }

        $r->rule()
            ->field('No', $sale->number)
            ->field('Tgl', $sale->sold_at->format('d/m/Y'))
            ->field('Plg', $sale->customer->name)
            ->rule();

        foreach ($sale->items as $it) {
            $unit = $it->unit === SaleUnit::Pack ? $it->product->pack_unit : $it->product->unit;
            $r->text($it->product->name)
                ->pair('  '.$this->num($it->quantity).' '.$unit.' x '.$this->num($it->unit_price), $this->num($it->subtotal));
        }

        $r->rule()->pair('TOTAL', $this->rp($sale->total), bold: true);

        if (! $voided) {
            if ($sale->paid_amount > 0 && $sale->remaining() > 0) {
                $r->pair('Dibayar', $this->rp($sale->paid_amount))
                    ->pair('SISA', $this->rp($sale->remaining()), bold: true);
            }
            if ($sale->remaining() > 0 && $sale->due_at) {
                $r->pair('Jatuh tempo', $sale->due_at->format('d/m/Y'));
            }
        }

        $this->trays($r, $sale);

        if (! $voided) {
            $r->rule()->center($sale->remaining() > 0 ? ($sale->paid_amount > 0 ? 'BELUM LUNAS' : 'BELUM DIBAYAR') : 'LUNAS', bold: true);
            $bank = config('telur.business.bank');
            if ($bank && $sale->remaining() > 0) {
                $r->center('Transfer ke:')->center($bank);
            }
        }

        return $this->footer($r);
    }

    public function payment(Payment $payment, int $paper = 58): ThermalReceipt
    {
        $payment->loadMissing(['customer', 'allocations.sale']);
        $r = $this->header(new ThermalReceipt($paper));
        $voided = (bool) $payment->voided_at;

        $r->center('KWITANSI PEMBAYARAN', bold: true);
        if ($voided) {
            $r->center('*** DIBATALKAN ***', bold: true);
        }

        $r->rule()
            ->field('No', self::paymentNumber($payment))
            ->field('Tgl', $payment->paid_at->format('d/m/Y'))
            ->field('Dari', $payment->customer->name)
            ->field('Cara', $payment->method->label())
            ->rule()
            ->text('Untuk nota:');

        foreach ($payment->allocations as $al) {
            $r->pair('  '.$al->sale->number, $this->num($al->amount));
        }

        $r->rule()->pair('DIBAYAR', $this->rp($payment->amount), bold: true);

        if ($payment->note) {
            $r->text('Ket: '.$payment->note);
        }

        if (! $voided) {
            $open = Sale::open()->where('customer_id', $payment->customer_id)
                ->selectRaw('COALESCE(SUM(total - paid_amount), 0) as rest')->value('rest');
            $r->pair('Sisa piutang', $this->rp((int) $open));
        }

        return $this->footer($r, 'Terima kasih atas pembayarannya.');
    }

    public static function paymentNumber(Payment $payment): string
    {
        return 'BYR-'.str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT);
    }

    private function header(ThermalReceipt $r): ThermalReceipt
    {
        $b = config('telur.business');
        $r->center(mb_strtoupper($b['name']), bold: true, big: true);
        foreach (['tagline', 'address'] as $key) {
            if ($b[$key]) {
                $r->center($b[$key]);
            }
        }
        if ($b['phone']) {
            $r->center('Telp/WA '.$b['phone']);
        }

        return $r;
    }

    private function trays(ThermalReceipt $r, Sale $sale): void
    {
        $moves = $sale->trayMovements->groupBy(fn ($m) => $m->tray_type->value);
        if ($moves->isEmpty()) {
            return;
        }

        $r->rule();
        foreach (TrayType::cases() as $type) {
            if (! $moves->has($type->value)) {
                continue;
            }
            $out = (int) $moves[$type->value]->sum('qty_out');
            $in = (int) $moves[$type->value]->sum('qty_in');
            $r->text($type->label())
                ->pair('  Keluar / kembali', $out.' / '.$in)
                ->pair('  Saldo di pelanggan', (string) $this->trays->balance($sale->customer_id, $type));
        }
    }

    private function footer(ThermalReceipt $r, ?string $note = null): ThermalReceipt
    {
        $note ??= config('telur.business.invoice_note');

        $r->rule();
        if ($note) {
            $r->center($note);
        }

        return $r->center('Dicetak '.now()->format('d/m/Y H:i'));
    }

    private function num(int $n): string
    {
        return number_format($n, 0, ',', '.');
    }

    private function rp(int $n): string
    {
        return 'Rp'.$this->num($n);
    }
}
