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
            'proof_path' => ['required_if:status,REFUNDED', 'nullable', 'string', 'starts_with:temp/', 'max:255'],
        ];
    }
}
