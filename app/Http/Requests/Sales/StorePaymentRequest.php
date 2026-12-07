<?php

namespace App\Http\Requests\Sales;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', Rule::exists('customers', 'id')],
            'sale_id' => ['nullable', 'integer', Rule::exists('sales', 'id')],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['required', Rule::in(['cash', 'transfer'])],
            'note' => ['nullable', 'string', 'max:200'],
            'return_to' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function attributes(): array
    {
        return ['customer_id' => 'pelanggan', 'amount' => 'jumlah bayar', 'paid_at' => 'tanggal bayar', 'method' => 'cara bayar', 'note' => 'catatan'];
    }
}
