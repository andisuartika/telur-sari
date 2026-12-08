<?php

namespace App\Http\Requests\Sales;

use App\Models\Sale;
use Illuminate\Validation\Rule;

/** Ubah nota: sama dengan buat nota, tanpa pembayaran. Pelanggan lama tetap boleh walau sudah nonaktif. */
class UpdateSaleRequest extends StoreSaleRequest
{
    public function rules(): array
    {
        $current = Sale::whereKey($this->route('id'))->value('customer_id');

        return array_merge(collect(parent::rules())->except(['paid_amount', 'payment_method'])->all(), [
            'customer_id' => ['required', Rule::exists('customers', 'id')->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $current))],
        ]);
    }
}
