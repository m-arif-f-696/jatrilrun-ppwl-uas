<?php

namespace App\Http\Requests\Transaction;

use App\Http\Requests\RunnerRequest;

class ProcessPaymentRequest extends RunnerRequest
{
    public function rules(): array
    {
        return [
            'payment_method' => ['required', 'string', 'max:50'],
            'proof_path' => ['required', 'string', 'starts_with:temp/', 'max:255'],
        ];
    }
}
