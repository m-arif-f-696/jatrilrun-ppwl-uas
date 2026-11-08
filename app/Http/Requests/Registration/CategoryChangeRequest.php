<?php

namespace App\Http\Requests\Registration;

use App\Http\Requests\RunnerRequest;

class CategoryChangeRequest extends RunnerRequest
{
    public function rules(): array
    {
        return [
            'to_category_id' => ['required', 'uuid'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
