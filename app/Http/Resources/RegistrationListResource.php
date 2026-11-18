<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * Item daftar registrasi: semua field registrasi + atribut datar untuk tabel peserta admin.
 */
class RegistrationListResource extends RegistrationResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'runner_name' => $this->runner?->name,
            'runner_email' => $this->runner?->email,
            'category_name' => $this->category?->categoryType?->name,
            'checked_in' => $this->ticket?->checked_in !== null,
            'checked_in_at' => $this->ticket?->checked_in?->toIso8601String(),
        ];
    }
}
