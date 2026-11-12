<?php

namespace App\Http\Requests\RegistrationLog;

use App\Enums\RegistrationAction;
use App\Http\Requests\ApiRequest;

class IndexRegistrationLogRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'cursor' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.config('registration_logs.max_per_page')],
            'registration_id' => ['nullable', 'uuid'],
            'event_id' => ['nullable', 'uuid'],
            'action' => ['nullable', 'string', 'in:'.implode(',', array_column(RegistrationAction::cases(), 'value'))],
        ];
    }
}
