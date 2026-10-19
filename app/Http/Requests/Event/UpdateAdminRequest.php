<?php

namespace App\Http\Requests\Event;

use App\Enums\EventRole;
use App\Http\Requests\SuperAdminRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateAdminRequest extends SuperAdminRequest
{
    public function rules(): array
    {
        return [
            'permission' => ['required', new Enum(EventRole::class)],
        ];
    }
}
