<?php

namespace App\Http\Requests\Master;

class SupplierRequest extends PartyRequest
{
    protected function table(): string
    {
        return 'suppliers';
    }

    public function rules(): array
    {
        return parent::rules() + [
            'bank_name' => ['nullable', 'string', 'max:50'],
            'bank_account_no' => ['nullable', 'string', 'max:40', 'regex:/^[0-9\-\s]+$/'],
            'bank_account_name' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return parent::attributes() + [
            'bank_name' => 'nama bank',
            'bank_account_no' => 'nomor rekening',
            'bank_account_name' => 'atas nama rekening',
        ];
    }
}
