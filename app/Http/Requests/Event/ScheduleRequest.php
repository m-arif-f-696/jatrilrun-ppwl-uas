<?php

namespace App\Http\Requests\Event;

use App\Http\Requests\ApiRequest;

class ScheduleRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }
}
