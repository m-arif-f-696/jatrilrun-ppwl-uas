<?php

namespace App\Http\Requests\Profiles;

use App\Enums\UserRole;
use App\Http\Requests\ApiRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Exceptions\HttpResponseException;
use Override;

class UpdateRequest extends ApiRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->role === UserRole::Runner->value;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'nullable|string|max:100',
            'phone_number' => 'nullable|string|max:15|unique:users,phone_number',
            'gender' => 'nullable|in:male,female',
            'date_of_birth' => 'nullable|date_format:Y-m-d',
            'id_card' => 'nullable|string|max:16',
            'type_id_card' => 'nullable|in:ktp,sim',
            'blood_type' => 'nullable|in:A,B,AB,O',
            'emergency_contacts' => 'nullable|array',
            'emergency_contacts.*.contact_name' => 'required_with:emergency_contacts|string|max:255',
            'emergency_contacts.*.relationship' => 'required_with:emergency_contacts|string|max:255',
            'emergency_contacts.*.phone_number' => 'required_with:emergency_contacts|string|max:15',
        ];
    }

    public function messages()
    {
        return [
            'name.max' => 'Nama maksimal 100 karakter',
            'phone_number.max' => 'Nomor telepon maksimal 15 karakter',
            'phone_number.unique' => 'Nomor telepon sudah terdaftar',
            'gender.in' => 'Gender tidak valid',
            'date_of_birth.date_format' => 'Format tanggal lahir tidak valid',
            'id_card.max' => 'Nomor KTP maksimal 16 karakter',
            'type_id_card.in' => 'Tipe KTP tidak valid',
            'blood_type.in' => 'Golongan darah tidak valid',
            'emergency_contacts.array' => 'Kontak darurat harus dalam bentuk array',
            'emergency_contacts.*.contact_name.required_with' => 'Nama kontak darurat wajib diisi',
            'emergency_contacts.*.contact_name.max' => 'Nama kontak darurat maksimal 255 karakter',
            'emergency_contacts.*.relationship.required_with' => 'Hubungan kontak darurat wajib diisi',
            'emergency_contacts.*.relationship.max' => 'Hubungan kontak darurat maksimal 255 karakter',
            'emergency_contacts.*.phone_number.required_with' => 'Nomor telepon kontak darurat wajib diisi',
            'emergency_contacts.*.phone_number.max' => 'Nomor telepon kontak darurat maksimal 15 karakter',
        ];
    }

    #[Override]
    protected function failedAuthorization()
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Anda tidak memiliki akses untuk mengupdate profile',
        ], 403));
    }
}
