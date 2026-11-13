<?php

namespace App\Http\Requests\Transaction;

use App\Enums\PaymentMethod;
use App\Http\Requests\RunnerRequest;

class ProcessPaymentRequest extends RunnerRequest
{
    public function rules(): array
    {
        return [
            'payment_method' => ['required', 'string', 'in:'.implode(',', array_column(PaymentMethod::cases(), 'value'))],
            'proof_path' => ['required', 'string', 'starts_with:temp/', 'max:255'],
        ];
    }
}
