<?php

namespace App\Http\Requests\Registration;

use App\Http\Requests\AdminRequest;

class UpdateRegistrationRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'string'],
            'bib_number' => ['sometimes', 'nullable', 'string', 'max:50'],
        ];
    }
}
