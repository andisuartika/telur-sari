<?php

namespace App\Http\Requests\Master;

class CustomerRequest extends PartyRequest
{
    protected function table(): string
    {
        return 'customers';
    }

    public function rules(): array
    {
        return parent::rules() + [
            'customer_type' => ['nullable', 'string', 'max:30'],
            'credit_limit' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
        ];
    }

    public function attributes(): array
    {
        return parent::attributes() + [
            'customer_type' => 'jenis pelanggan',
            'credit_limit' => 'batas piutang',
        ];
    }
}
