<?php

namespace App\Http\Requests\Registration;

use App\Enums\RegistrationStatus;
use App\Http\Requests\ApiRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class IndexRegistrationRequest extends ApiRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Wajib untuk admin/superadmin (daftar peserta satu event); opsional untuk runner.
            'event_id' => ['nullable', 'uuid'],
            // Alternatif event_id: event di-resolve dari slug dan ikut dikembalikan di response.
            'slug' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'uuid'],
            'status' => ['nullable', 'string', 'in:'.implode(',', array_column(RegistrationStatus::cases(), 'value'))],
            // Nama peserta, email, atau nomor BIB.
            'search' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
