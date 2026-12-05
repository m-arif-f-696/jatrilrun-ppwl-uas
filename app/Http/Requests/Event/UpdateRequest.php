<?php

namespace App\Http\Requests\Event;

use App\Enums\EventRole;
use App\Http\Requests\AdminRequest;
use App\Models\EventAdmin;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Override;

class UpdateRequest extends AdminRequest
{
    public function authorize(): bool
    {
        if (! parent::authorize()) {
            return false;
        }

        if (! $this->has('organizer_id')) {
            return true;
        }

        $user = $this->user();
        if ($user?->hasRole('superadmin')) {
            return true;
        }

        return EventAdmin::query()
            ->where('event_id', $this->route('id'))
            ->where('admin_id', $user?->id)
            ->where('permission', EventRole::Leader->value)
            ->exists();
    }

    #[Override]
    protected function failedAuthorization(): void
    {
        if ($this->has('organizer_id') && parent::authorize()) {
            throw new HttpResponseException(response()->json([
                'message' => 'Hanya leader event atau superadmin yang dapat mengubah penyelenggara',
            ], 403));
        }

        parent::failedAuthorization();
    }

    public function rules(): array
    {
        // Admin hanya boleh memindahkan event ke organizer yang dia ikuti; superadmin ke organizer mana pun.
        $organizerRule = $this->user()?->hasRole('superadmin')
            ? Rule::exists('organizers', 'id')
            : Rule::exists('organizer_admins', 'organizer_id')->where('admin_id', $this->user()?->id);

        return [
            'organizer_id' => ['sometimes', 'required', 'uuid', $organizerRule],
            'name' => ['sometimes', 'string', 'max:255'],
            'type' => ['sometimes', 'string', 'in:trail_run,run,virtual_challenge'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date', 'after_or_equal:start_date'],
            'start_location' => ['sometimes', 'string', 'max:255'],
            'latitude' => ['sometimes', 'decimal:8'],
            'longitude' => ['sometimes', 'decimal:8'],
            'description' => ['sometimes', 'string'],
            'banner_image' => ['sometimes', 'nullable', 'string', 'max:255'],
            'refund_terms' => ['sometimes', 'nullable', 'date'],
            'refund_percentage' => ['sometimes', 'decimal:0,2', 'min:0', 'max:100'],
            // status tidak diubah lewat update: gunakan endpoint publish / cancel.
            'registration_open_at' => ['sometimes', 'date'],
            'registration_close_at' => ['sometimes', 'date', 'after:registration_open_at'],
        ];
    }
}
