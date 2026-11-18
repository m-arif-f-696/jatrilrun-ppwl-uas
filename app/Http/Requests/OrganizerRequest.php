<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Http\Exceptions\HttpResponseException;
use Override;

class OrganizerRequest extends ApiRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }
        // Superadmin mengelola semua event; admin harus berasal dari organizer.
        if ($user->role === UserRole::SuperAdmin->value) {
            return true;
        }

        // Evaluasi Role dan Session
        $isAdmin = $user->role === UserRole::Admin->value; // Menggunakan Strict Comparison (===)
        $isOrganizerAdmin = (bool) $this->session()->get('is_organizer_admin', false);

        return $isAdmin && $isOrganizerAdmin;
    }

    #[Override]
    protected function failedAuthorization()
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Akses ini diperuntukan untuk Admin dari Organizer atau Super Admin',
        ], 403));
    }
}
