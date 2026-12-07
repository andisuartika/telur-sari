<?php

namespace App\Http\Requests\Master;

class CustomerRequest extends PartyRequest
{
    protected function table(): string
    {
        return 'customers';
    }
}
