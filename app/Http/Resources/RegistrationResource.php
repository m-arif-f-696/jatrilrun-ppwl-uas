<?php

namespace App\Http\Resources;

use App\Http\Resources\Event\CategoryResource;
use App\Http\Resources\Event\EventResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RegistrationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'runner_id' => $this->runner_id,
            'event_id' => $this->event_id,
            'category_id' => $this->category_id,
            'bib_number' => $this->bib_number,
            'status' => $this->status?->value ?? $this->status,
            'slot_reserved_until' => $this->slot_reserved_until?->toIso8601String(),
            'runner' => $this->whenLoaded('runner', fn () => [
                'id' => $this->runner->id,
                'name' => $this->runner->name,
                'email' => $this->runner->email,
            ]),
            // Profil peserta (hanya jika relasi runner.runner dimuat); data sensitif dimasker.
            'runner_profile' => $this->when(
                $this->relationLoaded('runner') && $this->runner?->relationLoaded('runner'),
                fn () => $this->maskedRunnerProfile()
            ),
            'event' => new EventResource($this->whenLoaded('event')),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'ticket' => new TicketResource($this->whenLoaded('ticket')),
            'category_change_requests' => $this->whenLoaded(
                'categoryChangeRequests',
                fn () => CategoryChangeRequestResource::collection($this->categoryChangeRequests)
            ),
            'transaction' => $this->whenLoaded('transactions', function () {
                $transaction = $this->transactions->first();

                return $transaction ? [
                    'id' => $transaction->id,
                    'amount' => $transaction->amount,
                    'payment_status' => $transaction->payment_status?->value ?? $transaction->payment_status,
                    'expired' => $transaction->expired?->toIso8601String(),
                    'notes' => $transaction->notes,
                ] : null;
            }),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Profil peserta untuk admin; nomor telepon dan identitas dimasker (4 karakter pertama saja yang terlihat).
     *
     * @return array<string, mixed>
     */
    private function maskedRunnerProfile(): array
    {
        $user = $this->runner;
        $profile = $user->runner;

        return [
            'name' => $user->name,
            'email' => $user->email,
            'phone_number' => self::mask($user->phone_number),
            'gender' => $profile?->gender,
            'date_of_birth' => $profile?->date_of_birth,
            'blood_type' => $profile?->blood_type,
            'type_id_card' => $profile?->type_id_card,
            'id_card' => self::mask($profile?->id_card),
            'emergency_contacts' => ($profile?->emergencyContacts ?? collect())->map(fn ($contact) => [
                'contact_name' => $contact->contact_name,
                'relationship' => $contact->relationship,
                'phone_number' => self::mask($contact->phone_number),
            ])->values(),
        ];
    }

    private static function mask(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return substr($value, 0, 4).str_repeat('•', max(strlen($value) - 4, 4));
    }
}
