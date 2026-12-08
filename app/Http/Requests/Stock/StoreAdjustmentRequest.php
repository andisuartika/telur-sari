<?php

namespace App\Http\Requests\Stock;

use App\Enums\AdjustmentReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'batch_id' => ['required', 'integer', Rule::exists('batches', 'id')],
            'reason' => ['required', Rule::enum(AdjustmentReason::class)],
            'direction' => [Rule::requiredIf(fn () => $this->input('reason') === AdjustmentReason::Opname->value), 'nullable', Rule::in(['minus', 'plus'])],
            'unit' => ['required', Rule::in(['pack', 'base'])],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'adjusted_at' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:500'],
            'return_to' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function attributes(): array
    {
        return [
            'batch_id' => 'barang (batch)', 'reason' => 'alasan', 'direction' => 'arah selisih', 'unit' => 'satuan',
            'quantity' => 'jumlah', 'adjusted_at' => 'tanggal', 'note' => 'catatan',
        ];
    }
}
