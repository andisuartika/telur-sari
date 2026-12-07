<?php

namespace App\Http\Requests\Purchases;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Baris yang sama sekali kosong (baris cadangan di form) diabaikan. */
    protected function prepareForValidation(): void
    {
        $lines = collect((array) $this->input('lines'))
            ->filter(fn ($l) => is_array($l) && collect($l)->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty())
            ->values()
            ->all();

        $this->merge(['lines' => $lines]);
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', Rule::exists('suppliers', 'id')->where('is_active', true)],
            'purchased_at' => ['required', 'date', 'before_or_equal:today'],
            'invoice_no' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', Rule::in(['cash', 'transfer', 'credit'])],
            'due_at' => ['nullable', 'required_if:payment_method,credit', 'date', 'after_or_equal:purchased_at'],
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            ...LineRules::for('lines.*.'),
        ];
    }

    public function attributes(): array
    {
        return ['supplier_id' => 'supplier', 'purchased_at' => 'tanggal', 'invoice_no' => 'nomor nota', 'note' => 'catatan', 'payment_method' => 'cara pembayaran', 'due_at' => 'jatuh tempo', 'lines' => 'barang', ...LineRules::attributes('lines.*.')];
    }

    public function messages(): array
    {
        return ['lines.required' => 'Tambahkan minimal satu barang.', 'lines.min' => 'Tambahkan minimal satu barang.'];
    }
}
