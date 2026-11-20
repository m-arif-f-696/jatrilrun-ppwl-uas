<?php

namespace App\Http\Requests\Registration;

use App\Http\Requests\AdminSuperAdminRequest;

class CheckInRequest extends AdminSuperAdminRequest
{
    public function rules(): array
    {
        return [
            // Wajib untuk scan QR; dikosongkan saat check-in manual oleh petugas.
            'token' => ['nullable', 'string', 'max:255'],
        ];
    }
}
