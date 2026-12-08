<?php

namespace App\Http\Requests\Sales;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Baris yang sama sekali kosong (baris cadangan di form) diabaikan. */
    protected function prepareForValidation(): void
    {
        $lines = collect((array) $this->input('lines'))
            ->filter(fn ($l) => is_array($l) && collect($l)->except('unit')->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty())
            ->values()
            ->all();

        $this->merge(['lines' => $lines]);
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', Rule::exists('customers', 'id')->where('is_active', true)],
            'sold_at' => ['required', 'date', 'before_or_equal:today'],
            'due_at' => ['nullable', 'date', 'after_or_equal:sold_at'],
            'note' => ['nullable', 'string', 'max:500'],
            'paid_amount' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'payment_method' => [Rule::requiredIf(fn () => (int) $this->input('paid_amount') > 0), 'nullable', Rule::in(['cash', 'transfer'])],
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            'lines.*.batch_id' => ['required', 'integer', Rule::exists('batches', 'id')],
            'lines.*.unit' => ['required', Rule::in(['pack', 'base'])],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'lines.*.unit_price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'trays' => ['nullable', 'array'],
            'trays.*.out' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'trays.*.in' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_id' => 'pelanggan', 'sold_at' => 'tanggal', 'due_at' => 'jatuh tempo', 'note' => 'catatan',
            'paid_amount' => 'jumlah dibayar', 'payment_method' => 'cara bayar', 'lines' => 'barang',
            'lines.*.batch_id' => 'batch', 'lines.*.unit' => 'satuan', 'lines.*.quantity' => 'jumlah', 'lines.*.unit_price' => 'harga jual',
            'trays.paper.out' => 'krat kertas keluar', 'trays.paper.in' => 'krat kertas kembali',
            'trays.plastic.out' => 'krat plastik keluar', 'trays.plastic.in' => 'krat plastik kembali',
        ];
    }

    public function messages(): array
    {
        return ['lines.required' => 'Tambahkan minimal satu barang.', 'lines.min' => 'Tambahkan minimal satu barang.'];
    }
}
