<?php

namespace App\Http\Requests\Registration;

use App\Http\Requests\RunnerRequest;

class CancelRegistrationRequest extends RunnerRequest
{
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:1000'],
            'no_rekening' => ['required', 'string', 'max:100'],
            'provider' => ['required', 'string', 'max:100'],
        ];
    }
}
