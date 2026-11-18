<?php

namespace App\Http\Requests\Refund;

use App\Http\Requests\AdminRequest;

class ReviewRefundRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:APPROVED,REJECTED,REFUNDED'],
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
            // Nominal refund bisa disesuaikan admin saat menyetujui (default: hasil kebijakan event).
            'refund_amount' => ['exclude_unless:status,APPROVED', 'nullable', 'numeric', 'gt:0'],
            'proof_path' => ['required_if:status,REFUNDED', 'nullable', 'string', 'starts_with:temp/', 'max:255'],
        ];
    }
}
