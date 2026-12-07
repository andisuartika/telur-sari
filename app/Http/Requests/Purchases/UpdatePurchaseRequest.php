<?php

namespace App\Http\Requests\Purchases;

use App\Models\Purchase;
use Illuminate\Validation\Rule;

/** Ubah pembelian. Barang hanya divalidasi (dan dipakai) selama stok pembelian belum tersentuh. */
class UpdatePurchaseRequest extends StorePurchaseRequest
{
    public function purchase(): Purchase
    {
        return $this->purchase ??= Purchase::with('batches')->findOrFail((int) $this->route('id'));
    }

    private ?Purchase $purchase = null;

    public function linesEditable(): bool
    {
        return $this->purchase()->batches->every(fn ($b) => $b->qty_remaining === $b->qty_in);
    }

    public function rules(): array
    {
        $purchase = $this->purchase();

        $rules = [
            // Supplier yang kini nonaktif tetap boleh dipertahankan.
            'supplier_id' => ['required', Rule::exists('suppliers', 'id')->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $purchase->supplier_id))],
            'purchased_at' => ['required', 'date', 'before_or_equal:today'],
            'invoice_no' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', Rule::in(['cash', 'transfer', 'credit'])],
            'due_at' => ['nullable', 'required_if:payment_method,credit', 'date', 'after_or_equal:purchased_at'],
        ];

        if ($this->linesEditable()) {
            $rules += [
                'lines' => ['required', 'array', 'min:1', 'max:50'],
                'lines.*.batch_id' => ['nullable', 'integer'],
                ...LineRules::for('lines.*.', $purchase->batches->pluck('product_id')->all()),
            ];
        }

        return $rules;
    }
}
