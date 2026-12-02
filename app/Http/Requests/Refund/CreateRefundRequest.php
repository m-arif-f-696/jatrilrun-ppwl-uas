<?php

namespace App\Http\Requests\Refund;

use App\Http\Requests\RunnerRequest;

class CreateRefundRequest extends RunnerRequest
{
    public function rules(): array
    {
        return [
            'registration_id' => ['required', 'uuid'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'no_rekening' => ['required', 'string', 'max:100'],
            'provider' => ['required', 'string', 'max:100'],
            'account_holder_name' => ['required', 'string', 'max:150'],
        ];
    }
}
