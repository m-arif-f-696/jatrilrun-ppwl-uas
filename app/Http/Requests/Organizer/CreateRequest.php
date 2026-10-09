<?php

namespace App\Http\Requests\Organizer;

use App\Http\Requests\SuperAdminRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class CreateRequest extends SuperAdminRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,svg|max:2048',
            'description' => 'required|string',
            'email' => 'required|email|max:100',
            'phone_number' => 'required|string|max:15',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi',
            'name.string' => 'Nama harus berupa string',
            'name.max' => 'Nama maksimal 100 karakter',
            'logo.image' => 'Logo harus berupa gambar',
            'logo.mimes' => 'Logo harus berformat jpeg, png, jpg, atau svg',
            'logo.max' => 'Logo maksimal 2MB',
            'description.required' => 'Deskripsi wajib diisi',
            'description.string' => 'Deskripsi harus berupa string',
            'email.required' => 'Email wajib diisi',
            'email.email' => 'Email tidak valid',
            'email.max' => 'Email maksimal 100 karakter',
            'phone_number.required' => 'Nomor telepon wajib diisi',
            'phone_number.string' => 'Nomor telepon harus berupa string',
            'phone_number.max' => 'Nomor telepon maksimal 15 karakter',
        ];
    }
}
