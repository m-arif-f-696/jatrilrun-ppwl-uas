<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\SuperAdminRequest;

class IndexRequest extends SuperAdminRequest
{
    /**
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'search' => 'nullable|string',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'page.integer' => 'Halaman harus berupa angka.',
            'per_page.integer' => 'Per halaman harus berupa angka.',
            'page.min' => 'Halaman minimal 1.',
            'per_page.min' => 'Per halaman minimal 1.',
            'per_page.max' => 'Per halaman maksimal 100.',
        ];
    }
}
