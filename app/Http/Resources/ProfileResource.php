<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->whenLoaded('user', fn () => $this->user->name),
            'email' => $this->whenLoaded('user', fn () => $this->user->email),
            'phone_number' => $this->whenLoaded('user', fn () => $this->user->phone_number),
            'gender' => $this->gender,
            'date_of_birth' => $this->date_of_birth,
            'id_card' => $this->id_card,
            'type_id_card' => $this->type_id_card,
            'blood_type' => $this->blood_type,
            'profile_status' => $this->whenLoaded('user', fn () => $this->user->profile_status),
            'emergency_contacts' => $this->whenLoaded('emergencyContacts', function () {
                return $this->emergencyContacts->map(function ($contact) {
                    return [
                        'contact_name' => $contact->contact_name,
                        'relationship' => $contact->relationship,
                        'phone_number' => $contact->phone_number,
                    ];
                });
            }),
        ];
    }
}
