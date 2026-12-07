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
            // Satu status atau beberapa dipisah koma, mis. PENDING,APPROVED (refund yang masih perlu ditangani admin).
            'status' => ['nullable', 'string', function (string $attribute, mixed $value, \Closure $fail): void {
                $allowed = array_column(RefundStatus::cases(), 'value');
                foreach (explode(',', (string) $value) as $status) {
                    if (! in_array($status, $allowed, true)) {
                        $fail('Status refund tidak valid.');

                        return;
                    }
                }
            }],
            'search' => ['nullable', 'string', 'max:255'],
            'event_id' => ['nullable', 'uuid'],
        ];
    }
}
