<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Http\Exceptions\HttpResponseException;
use Override;

class AdminRequest extends ApiRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return in_array($this->user()->role, [
            UserRole::Admin->value,
            UserRole::SuperAdmin->value,
        ], true);
    }

    #[Override]
    protected function failedAuthorization()
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Akses ini diperuntukan untuk Admin',
        ], 403));
    }
}
