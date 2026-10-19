<?php

namespace App\Http\Requests\Event;

use App\Http\Requests\ApiRequest;

class CategoryStoreRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'event_id' => ['required', 'uuid', 'exists:events,id'],
            'category_type_id' => ['nullable', 'uuid', 'exists:category_types,id'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'max_participant' => ['nullable', 'integer', 'min:0'],
            'quota' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
