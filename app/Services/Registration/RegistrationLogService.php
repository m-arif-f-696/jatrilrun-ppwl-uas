<?php

namespace App\Services\Registration;

use App\Enums\RegistrationAction;
use App\Jobs\LogRegistrationAction;
use Illuminate\Support\Facades\Log;

class RegistrationLogService
{
    /**
     * Create a new class instance.
     */
    public function log(
        string $registrationId,
        RegistrationAction $action,
        ?string $actorBy = null,
        ?string $fromCategoryId = null,
        ?string $toCategoryId = null,
        ?string $notes = null,
        ?string $relatedRequestId = null
    ): void {

        Log::info("Logging registration action: {$action->value} for registration ID: $registrationId", [
            'actor_by' => $actorBy,
            'from_category_id' => $fromCategoryId,
            'to_category_id' => $toCategoryId,
        ]);
        // Panggil Job agar dieksekusi secara Asynchronous / Background
        LogRegistrationAction::dispatch(
            $registrationId,
            $action,
            $actorBy,
            $fromCategoryId,
            $toCategoryId,
            $notes,
            $relatedRequestId
        );
    }
}
