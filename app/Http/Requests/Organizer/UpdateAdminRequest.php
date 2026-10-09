<?php

namespace App\Http\Requests\Organizer;

use App\Http\Requests\SuperAdminRequest;

class UpdateAdminRequest extends SuperAdminRequest
{
    public function rules(): array
    {
        return [
            'position' => 'required|string|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'position.required' => 'Posisi wajib diisi',
            'position.string' => 'Posisi harus berupa string',
            'position.max' => 'Posisi tidak boleh lebih dari 100 karakter',
        ];
    }
}
