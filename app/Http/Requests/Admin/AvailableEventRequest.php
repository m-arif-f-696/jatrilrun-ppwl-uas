<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\SuperAdminRequest;

class AvailableEventRequest extends SuperAdminRequest
{
    /**
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'search' => 'nullable|string',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
        ];
    }
}
