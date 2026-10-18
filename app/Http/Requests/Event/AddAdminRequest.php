<?php

namespace App\Http\Requests\Event;

use App\Enums\EventRole;
use App\Http\Requests\SuperAdminRequest;
use Illuminate\Validation\Rules\Enum;

class AddAdminRequest extends SuperAdminRequest
{
    public function rules(): array
    {
        return [
            'admin_id' => ['required', 'uuid', 'exists:users,id'],
            'permission' => ['required', new Enum(EventRole::class)],
        ];
    }
}
