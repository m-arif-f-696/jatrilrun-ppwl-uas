<?php

namespace App\Http\Requests\Profiles;

use Illuminate\Contracts\Validation\ValidationRule;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Override;

class GetRequest extends FormRequest
{
     /**
     * Admin and Super Admin only
     */
    public function authorize(): bool
    {
        return $this->user()->role == UserRole::Admin->value || $this->user()->role == UserRole::SuperAdmin->value;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            //
        ];
    }

    
    #[Override]
    protected function failedAuthorization()
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Akses ini diperuntukan untuk Admin dan Super Admin',
        ], 403));
    }
}
