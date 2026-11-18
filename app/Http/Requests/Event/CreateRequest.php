<?php

namespace App\Http\Requests\Event;

use App\Enums\UserRole;
use App\Http\Requests\AdminRequest;
use App\Models\OrganizerAdmin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Exceptions\HttpResponseException;

class CreateRequest extends AdminRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $organizerId = $this->input('organizer_id');

        // Superadmin boleh membuat event untuk organizer mana pun (organizer divalidasi oleh rules).
        if ($user?->role === UserRole::SuperAdmin->value) {
            return is_string($organizerId);
        }

        $permissions = once(fn () => OrganizerAdmin::query()
            ->where('organizer_id', $organizerId)
            ->where('admin_id', $user?->id)
            ->exists());

        return $user !== null
            && $user->role === UserRole::Admin->value
            && is_string($organizerId)
            && $permissions;
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Admin harus terdaftar pada organizer untuk membuat event',
        ], 403));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'organizer_id' => 'required|uuid|exists:organizers,id',
            // Untuk tabel event
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|in:trail_run,run,virtual_challenge',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'start_location' => 'nullable|string|max:255',
            'latitude' => 'nullable|decimal:8',
            'longitude' => 'nullable|decimal:8',
            'description' => 'nullable|string',
            'banner_image' => 'nullable|string|max:255',
            'refund_terms' => 'nullable|string',
            'refund_percentage' => 'nullable|decimal:0,2|min:0|max:100',
            'status' => 'nullable|string|in:draft,published',
            'registration_open_at' => 'nullable|date',
            'registration_close_at' => 'nullable|date|after:registration_open_at',
            'article' => 'nullable|array',
            'article.*.title' => 'nullable|string|max:255',
            'article.*.rules_regulation' => 'nullable|string',
            'article.*.schedule_description' => 'nullable|string',
            'article.*.accommodation_info' => 'nullable|string',
            'categories' => 'nullable|array',
            'categories.*.category_type_id' => 'nullable|uuid|exists:category_types,id',
            'categories.*.name' => 'nullable|string|max:255',
            'categories.*.price' => 'nullable|decimal:0,2|min:0',
            'categories.*.max_participant' => 'nullable|integer|min:0',
            'categories.*.mandatory_gears' => 'nullable|array',
            'categories.*.mandatory_gears.*.name' => 'nullable|string|max:255',
            'categories.*.mandatory_gears.*.is_required' => 'nullable|boolean',
            'categories.*.route' => 'nullable|array',
            'categories.*.route.*.distance_km' => 'nullable|numeric|min:0|max:999999.99',
            'categories.*.route.*.elevation_gain_m' => 'nullable|integer',
            'categories.*.route.*.elevation_loss_m' => 'nullable|integer',
            'categories.*.route.*.highest_point_m' => 'nullable|integer',
            'categories.*.route.*.gpx_file' => 'nullable|string|max:255',
            'categories.*.route.*.checkpoints' => 'nullable|array',
            'categories.*.route.*.checkpoints.*.name' => 'nullable|string|max:255',
            'categories.*.route.*.checkpoints.*.km_location' => 'nullable|numeric|min:0|max:999999.99',
            'categories.*.route.*.checkpoints.*.type' => 'nullable|string|in:Start,Checkpoint,Aid_Station,Finish',
            'categories.*.route.*.checkpoints.*.cut_off_time' => ['nullable', 'string', 'regex:/^\d{1,3}:[0-5]\d:[0-5]\d$/'],
            'categories.*.route.*.checkpoints.*.notes' => 'nullable|string',
            'categories.*.route.*.checkpoints.*.elevation_m' => 'nullable|integer',
            'categories.*.route.*.checkpoints.*.lat' => 'nullable|numeric|between:-90,90',
            'categories.*.route.*.checkpoints.*.long' => 'nullable|numeric|between:-180,180',
        ];
    }
}
