<?php

namespace App\Http\Requests\Transaction;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Requests\ApiRequest;

class IndexTransactionRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'payment_status' => ['nullable', 'string', 'in:'.implode(',', array_column(PaymentStatus::cases(), 'value'))],
            'search' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['nullable', 'string', 'in:'.implode(',', array_column(PaymentMethod::cases(), 'value'))],
        ];
    }
}
