<?php

namespace App\Http\Requests;

class UploadMediaRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            // Field 'file' wajib ada, harus file valid, dan mendukung image atau gpx/xml
            'file' => [
                'required',
                'file',
                'max:10240', // Maksimal 10 MB
                'mimes:jpeg,png,jpg,gif,webp,gpx,xml',
            ],
            // Field tipe opsional jika ingin mengelompokkan folder di folder temp
            'type' => 'nullable|string|in:banner,photo,gpx',
        ];
    }

    /**
     * Custom pesan error validasi
     */
    public function messages(): array
    {
        return [
            'file.required' => 'File media wajib diunggah.',
            'file.mimes' => 'Format file harus berupa gambar (jpeg, png, jpg, gif, webp) atau file GPX (gpx, xml).',
            'file.max' => 'Ukuran file tidak boleh melebihi 10 MB.',
        ];
    }
}
