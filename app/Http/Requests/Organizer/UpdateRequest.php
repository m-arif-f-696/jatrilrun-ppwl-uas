<?php

namespace App\Http\Requests\Organizer;

use App\Http\Requests\SuperAdminRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateRequest extends SuperAdminRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'string|max:100',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'description' => 'nullable|string',
            'email' => 'nullable|email|max:100',
            'phone_number' => 'nullable|string|max:15',
        ];
    }

    public function messages(): array
    {
        return [
            'name.string' => 'Nama harus berupa string',
            'name.max' => 'Nama maksimal 100 karakter',
            'logo.image' => 'Logo harus berupa gambar',
            'logo.mimes' => 'Logo harus berformat jpeg, png, jpg, atau svg',
            'logo.max' => 'Logo maksimal 2MB',
            'description.string' => 'Deskripsi harus berupa string',
            'email.email' => 'Email tidak valid',
            'email.max' => 'Email maksimal 100 karakter',
            'phone_number.string' => 'Nomor telepon harus berupa string',
            'phone_number.max' => 'Nomor telepon maksimal 15 karakter',
        ];
    }
}
