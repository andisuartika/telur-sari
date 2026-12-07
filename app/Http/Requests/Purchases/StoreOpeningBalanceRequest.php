<?php

namespace App\Http\Requests\Purchases;

use Illuminate\Foundation\Http\FormRequest;

class StoreOpeningBalanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['received_at' => ['required', 'date', 'before_or_equal:today'], ...LineRules::for()];
    }

    public function attributes(): array
    {
        return ['received_at' => 'tanggal', ...LineRules::attributes()];
    }
}
