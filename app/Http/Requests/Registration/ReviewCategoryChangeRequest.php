<?php

namespace App\Http\Requests\Registration;

use App\Http\Requests\AdminRequest;

class ReviewCategoryChangeRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:APPROVED,REJECTED'],
            'reason' => ['required_if:status,REJECTED', 'nullable', 'string', 'max:1000'],
            'amount' => ['exclude_unless:status,APPROVED', 'nullable', 'numeric', 'min:0'],
            // Bukti transfer pengembalian dana; wajib saat menyetujui downgrade (divalidasi di service).
            'proof_path' => ['exclude_unless:status,APPROVED', 'nullable', 'string', 'starts_with:temp/', 'max:255'],
        ];
    }
}
