<?php

namespace App\Http\Requests\Event;

use App\Http\Requests\AdminSuperAdminRequest;

class CategoryTypeUpdateRequest extends AdminSuperAdminRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'color' => ['sometimes', 'nullable', 'string', 'max:50'],
            'distance_km' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
