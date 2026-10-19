<?php

namespace App\Http\Requests\Event;

use App\Http\Requests\AdminRequest;

class CategoryTypeStoreRequest extends AdminRequest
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
