<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Sale;
use App\Services\ReceiptService;
use App\Support\ThermalReceipt;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Struk thermal 58/80 mm: dicetak lewat dialog cetak browser atau aplikasi RawBT. */
class ReceiptController extends Controller
{
    public function __construct(private ReceiptService $receipts) {}

    public function sale(Request $request, int $id): View
    {
        $sale = Sale::findOrFail($id);
        $paper = ThermalReceipt::paper($request->query('lebar'));

        return view('receipts.show', [
            'receipt' => $this->receipts->sale($sale, $paper),
            'title' => 'Struk '.$sale->number,
            'backUrl' => route('sales.show', $sale->id),
            'backLabel' => 'Kembali ke nota',
        ]);
    }

    public function payment(Request $request, int $id): View
    {
        $payment = Payment::findOrFail($id);
        $paper = ThermalReceipt::paper($request->query('lebar'));

        return view('receipts.show', [
            'receipt' => $this->receipts->payment($payment, $paper),
            'title' => 'Kwitansi '.ReceiptService::paymentNumber($payment),
            'backUrl' => route('payments.index'),
            'backLabel' => 'Kembali ke pembayaran',
        ]);
    }
}
