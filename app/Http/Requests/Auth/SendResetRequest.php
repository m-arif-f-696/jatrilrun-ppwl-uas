<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Override;

class SendResetRequest extends FormRequest
{
   
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:100'],
        ];
    }

    
}
