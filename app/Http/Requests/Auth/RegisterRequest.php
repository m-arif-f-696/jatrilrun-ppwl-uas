<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\ApiRequest;

class RegisterRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            //
            'email' => ['required', 'email', 'max:100'],
            'password' => ['required', 'string'],
            'name' => ['required', 'string'],
        ];
    }
}
