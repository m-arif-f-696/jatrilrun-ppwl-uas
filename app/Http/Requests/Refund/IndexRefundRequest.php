<?php

namespace App\Http\Requests\Refund;

use App\Enums\RefundStatus;
use App\Http\Requests\ApiRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class IndexRefundRequest extends ApiRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'status' => ['nullable', 'string', 'in:'.implode(',', array_column(RefundStatus::cases(), 'value'))],
            'search' => ['nullable', 'string', 'max:255'],
            'event_id' => ['nullable', 'uuid'],
        ];
    }
}
