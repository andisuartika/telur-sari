<?php

namespace App\Http\Requests\Master;

class SupplierRequest extends PartyRequest
{
    protected function table(): string
    {
        return 'suppliers';
    }
}
