<?php

namespace App\Http\Requests\Event;

use App\Http\Requests\AdminRequest;
use Illuminate\Validation\Rule;

class UpdateRequest extends AdminRequest
{
    public function rules(): array
    {
        // Admin hanya boleh memindahkan event ke organizer yang dia ikuti; superadmin ke organizer mana pun.
        $organizerRule = $this->user()?->hasRole('superadmin')
            ? Rule::exists('organizers', 'id')
            : Rule::exists('organizer_admins', 'organizer_id')->where('admin_id', $this->user()?->id);

        return [
            'organizer_id' => ['sometimes', 'uuid', $organizerRule],
            'name' => ['sometimes', 'string', 'max:255'],
            'type' => ['sometimes', 'string', 'in:trail_run,run,virtual_challenge'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date', 'after_or_equal:start_date'],
            'start_location' => ['sometimes', 'string', 'max:255'],
            'latitude' => ['sometimes', 'decimal:8'],
            'longitude' => ['sometimes', 'decimal:8'],
            'description' => ['sometimes', 'string'],
            'banner_image' => ['sometimes', 'nullable', 'string', 'max:255'],
            'refund_terms' => ['sometimes', 'string'],
            'refund_percentage' => ['sometimes', 'decimal:0,2', 'min:0', 'max:100'],
            // status tidak diubah lewat update: gunakan endpoint publish / cancel.
            'registration_open_at' => ['sometimes', 'date'],
            'registration_close_at' => ['sometimes', 'date', 'after:registration_open_at'],
        ];
    }
}
