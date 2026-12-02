<?php

namespace App\Http\Requests\Event;

use App\Http\Requests\ApiRequest;

class GetRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'in:draft,published,cancelled,completed'],
            'type' => ['nullable', 'string', 'in:trail_run,run,virtual_challenge'],
            'organizer_id' => ['nullable', 'uuid', 'exists:organizers,id'],
            'phase' => ['nullable', 'string', 'in:upcoming,ongoing,completed'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
