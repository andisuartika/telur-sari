<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('products', 'name')->ignore($this->route('id'))],
            'unit' => ['required', 'string', Rule::exists('units', 'name')],
            'pack_unit' => ['required', 'string', Rule::exists('units', 'name')],
            'units_per_pack' => ['required', 'integer', 'min:1', 'max:100000'],
            'is_active' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama produk', 'unit' => 'satuan dasar', 'pack_unit' => 'satuan kemasan', 'units_per_pack' => 'isi per kemasan'];
    }
}
