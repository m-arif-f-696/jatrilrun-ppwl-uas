<?php

namespace App\Http\Requests\Profiles;

use App\Enums\UserRole;
use App\Http\Requests\ApiRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Exceptions\HttpResponseException;
use Override;

class CreateRequest extends ApiRequest
{
    /**
     * Hanya runner yang bisa membuat profile dan status profile harus belum diisi
     */
    public function authorize(): bool
    {
        return $this->user()->role === UserRole::Runner->value && ! $this->user()->profile_status;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'phone_number' => 'required|string|max:15|unique:users,phone_number',
            'gender' => 'required|in:male,female',
            'date_of_birth' => 'required|date_format:Y-m-d',
            'id_card' => 'required|string|max:16',
            'type_id_card' => 'required|in:ktp,sim',
            'blood_type' => 'required|in:A,B,AB,O',
            'emergency_contacts' => 'required|array|min:1',
            'emergency_contacts.*.contact_name' => 'required|string|max:255',
            'emergency_contacts.*.relationship' => 'required|string|max:255',
            'emergency_contacts.*.phone_number' => 'required|string|max:15',
        ];
    }

    public function messages()
    {
        return [
            'phone_number.required' => 'Nomor telepon wajib diisi',
            'phone_number.max' => 'Nomor telepon maksimal 15 karakter',
            'phone_number.unique' => 'Nomor telepon sudah terdaftar',
            'gender.required' => 'Jenis kelamin wajib diisi',
            'gender.in' => 'Jenis kelamin tidak valid (male, female)',
            'date_of_birth.required' => 'Tanggal lahir wajib diisi',
            'date_of_birth.date_format' => 'Tanggal lahir tidak valid',
            'id_card.required' => 'Nomor KTP wajib diisi',
            'id_card.max' => 'Nomor KTP maksimal 16 karakter',
            'type_id_card.required' => 'Jenis KTP wajib diisi',
            'type_id_card.in' => 'Jenis KTP tidak valid (ktp, sim)',
            'blood_type.required' => 'Golongan darah wajib diisi',
            'blood_type.in' => 'Golongan darah tidak valid (A, B, AB, O)',
            'emergency_contacts.required' => 'Kontak darurat wajib diisi',
            'emergency_contacts.min' => 'Kontak darurat minimal 1',
            'emergency_contacts.*.contact_name.required' => 'Nama kontak darurat wajib diisi',
            'emergency_contacts.*.relationship.required' => 'Hubungan kontak darurat wajib diisi',
            'emergency_contacts.*.phone_number.required' => 'Nomor telepon kontak darurat wajib diisi',
        ];
    }

    #[Override]
    protected function failedAuthorization()
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Anda tidak memiliki akses untuk membuat profile',
        ], 403));
    }
}
