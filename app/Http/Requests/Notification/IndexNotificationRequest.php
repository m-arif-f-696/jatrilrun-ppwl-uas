<?php

namespace App\Http\Requests\Notification;

use App\Http\Requests\ApiRequest;

class IndexNotificationRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'cursor' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.config('notifications.max_per_page')],
            'is_read' => ['nullable', 'boolean'],
        ];
    }
}
