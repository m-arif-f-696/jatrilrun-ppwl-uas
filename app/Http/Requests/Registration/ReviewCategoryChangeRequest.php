<?php

namespace App\Http\Requests\Registration;

use App\Http\Requests\AdminRequest;

class ReviewCategoryChangeRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:APPROVED,REJECTED'],
            'reason' => ['required_if:status,REJECTED', 'nullable', 'string', 'max:1000'],
            'amount' => ['exclude_unless:status,APPROVED', 'nullable', 'numeric', 'min:0'],
        ];
    }
}
