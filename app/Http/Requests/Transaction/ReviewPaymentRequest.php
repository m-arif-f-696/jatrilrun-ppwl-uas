<?php

namespace App\Http\Requests\Transaction;

use App\Http\Requests\AdminRequest;

class ReviewPaymentRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
