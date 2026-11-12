<?php

namespace App\Http\Requests\Registration;

use App\Http\Requests\AdminRequest;

class CheckInRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:255'],
        ];
    }
}
