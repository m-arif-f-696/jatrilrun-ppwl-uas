<?php

namespace App\Http\Requests\Organizer;

use App\Http\Requests\ApiRequest;

class GetRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'search' => 'nullable|string',
            'adminId' => 'nullable|uuid',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'adminId.uuid' => 'Admin ID tidak valid.',
            'page.integer' => 'Halaman harus berupa angka.',
            'per_page.integer' => 'Per halaman harus berupa angka.',
            'page.min' => 'Halaman minimal 1.',
            'per_page.min' => 'Per halaman minimal 1.',
            'per_page.max' => 'Per halaman maksimal 100.',
        ];
    }
}
