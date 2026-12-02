<?php

namespace App\Http\Requests\Event;

use App\Http\Requests\AdminRequest;

class MyEventRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'in:draft,published,cancelled,completed'],
            'type' => ['nullable', 'string', 'in:marathon,road_race'],
            'phase' => ['nullable', 'string', 'in:upcoming,ongoing,completed'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
