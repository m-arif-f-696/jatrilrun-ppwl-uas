<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Http\Exceptions\HttpResponseException;
use Override;

class RunnerRequest extends ApiRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->role == UserRole::Runner->value;
    }

    #[Override]
    protected function failedAuthorization()
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Akses ini diperuntukan untuk Runner',
        ], 403));
    }
}
