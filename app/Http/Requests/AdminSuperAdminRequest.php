<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Http\Exceptions\HttpResponseException;
use Override;

class AdminSuperAdminRequest extends ApiRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        if (! $this->user()) {
            return false;
        }

        $superAdminRole = $this->user()->role == UserRole::SuperAdmin->value;
        $adminRole = $this->user()->role == UserRole::Admin->value;
        
        return $superAdminRole || $adminRole; 
    }

    #[Override]
    protected function failedAuthorization()
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Akses ini diperuntukan untuk Super Admin dan Admin',
        ], 403));
    }
}
