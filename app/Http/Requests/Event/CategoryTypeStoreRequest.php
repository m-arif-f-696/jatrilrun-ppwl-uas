<?php

namespace App\Http\Requests\Event;

use App\Http\Requests\AdminSuperAdminRequest;

class CategoryTypeStoreRequest extends AdminSuperAdminRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:50'],
            'distance_km' => ['required', 'integer', 'min:0'],
        ];
    }
}
