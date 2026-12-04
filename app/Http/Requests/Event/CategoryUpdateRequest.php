<?php

namespace App\Http\Requests\Event;

use App\Http\Requests\ApiRequest;

class CategoryUpdateRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'category_type_id' => ['sometimes', 'nullable', 'uuid', 'exists:category_types,id'],
            'price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'quota' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'max_participant' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'mandatory_gears' => ['sometimes', 'array'],
            'mandatory_gears.*.name' => ['required', 'string', 'max:255'],
            'mandatory_gears.*.is_required' => ['sometimes', 'boolean'],
        ];
    }
}
