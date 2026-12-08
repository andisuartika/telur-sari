<?php

namespace App\Http\Requests\Stock;

use App\Enums\TrayType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTrayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
            'tray_type' => ['required', Rule::enum(TrayType::class)],
            'qty_out' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'qty_in' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'moved_at' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
            'return_to' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if (! $v->errors()->any() && (int) $this->input('qty_out') === 0 && (int) $this->input('qty_in') === 0) {
                $v->errors()->add('qty_out', 'Isi jumlah krat keluar atau kembali.');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'customer_id' => 'pelanggan', 'tray_type' => 'jenis krat', 'qty_out' => 'krat keluar',
            'qty_in' => 'krat kembali', 'moved_at' => 'tanggal', 'note' => 'catatan',
        ];
    }
}
