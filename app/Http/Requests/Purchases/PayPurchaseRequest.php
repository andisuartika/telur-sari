<?php

namespace App\Http\Requests\Purchases;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayPurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['required', Rule::in(['cash', 'transfer'])],
            'note' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function attributes(): array
    {
        return ['amount' => 'jumlah bayar', 'paid_at' => 'tanggal bayar', 'method' => 'cara bayar', 'note' => 'catatan'];
    }
}
