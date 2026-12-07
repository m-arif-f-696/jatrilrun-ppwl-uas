<?php

namespace App\Http\Requests\Registration;

use App\Enums\RegistrationStatus;
use App\Http\Requests\ApiRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class ExportParticipantRequest extends ApiRequest
{
    /**
     * Filter opsional yang sama dengan daftar peserta, agar hasil export mengikuti filter di layar.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'uuid'],
            'status' => ['nullable', 'string', 'in:'.implode(',', array_column(RegistrationStatus::cases(), 'value'))],
            'search' => ['nullable', 'string', 'max:255'],
        ];
    }
}
