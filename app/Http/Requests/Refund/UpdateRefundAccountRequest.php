<?php

namespace App\Http\Requests\Refund;

use App\Http\Requests\RunnerRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateRefundAccountRequest extends RunnerRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'no_rekening' => ['required', 'string', 'max:100'],
            'provider' => ['required', 'string', 'max:100'],
            'account_holder_name' => ['required', 'string', 'max:150'],
        ];
    }
}
