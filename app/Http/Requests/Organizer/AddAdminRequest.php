<?php

namespace App\Http\Requests\Organizer;

use App\Http\Requests\SuperAdminRequest;

class AddAdminRequest extends SuperAdminRequest
{
    public function rules(): array
    {
        return [
            'organizer_id' => 'required|exists:organizers,id',
            'admin_id' => 'required|exists:users,id',
            'position' => 'required|string|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'organizer_id.required' => 'ID organizer wajib diisi',
            'organizer_id.exists' => 'ID organizer tidak ditemukan',
            'admin_id.required' => 'ID Admin wajib diisi',
            'admin_id.exists' => 'ID Admin tidak ditemukan',
            'position.required' => 'Posisi wajib diisi',
            'position.string' => 'Posisi harus berupa string',
            'position.max' => 'Posisi tidak boleh lebih dari 100 karakter',
        ];
    }
}
