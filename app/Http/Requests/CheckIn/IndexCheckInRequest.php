<?php

namespace App\Http\Requests\CheckIn;

use App\Http\Requests\AdminRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class IndexCheckInRequest extends AdminRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            // checked_in = sudah check-in, pending = belum check-in (kosong = semua).
            'status' => ['nullable', 'string', 'in:checked_in,pending'],
            // Nama peserta atau nomor BIB.
            'search' => ['nullable', 'string', 'max:255'],
            // Awalan registration_id (UUID), minimal 8 karakter, untuk pencarian manual di lokasi.
            'registration_id' => ['nullable', 'string', 'min:8', 'max:36', 'regex:/^[0-9a-fA-F-]+$/'],
            // Filter tanggal check-in (Y-m-d), dipakai untuk log hari ini / arsip.
            'date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}
