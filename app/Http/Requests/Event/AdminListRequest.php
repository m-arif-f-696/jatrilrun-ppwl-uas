<?php

namespace App\Http\Requests\Event;

use App\Http\Requests\SuperAdminRequest;

class AdminListRequest extends SuperAdminRequest
{
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
