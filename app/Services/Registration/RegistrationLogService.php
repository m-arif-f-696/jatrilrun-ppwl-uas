<?php

namespace App\Services\Registration;

use App\Enums\RegistrationAction;
use App\Enums\UserRole;
use App\Jobs\LogRegistrationAction;
use App\Models\RegistrationLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Http\Exceptions\HttpResponseException;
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

    /**
     * Get registration logs for a specific user.
     */
    public function getRegistrationLogs(User $user, array $filters = []): CursorPaginator
    {
        if (! in_array($user->role, array_column(UserRole::cases(), 'value'), true)) {
            throw new HttpResponseException(response()->json([
                'message' => 'Akses log registrasi tidak diizinkan.',
            ], 403));
        }

        return RegistrationLog::query()
            ->visibleTo($user)
            ->when($filters['registration_id'] ?? null, fn ($query, $registrationId) => $query->where('registration_id', $registrationId))
            ->when($filters['event_id'] ?? null, fn ($query, $eventId) => $query->whereHas('registration', fn ($registrationQuery) => $registrationQuery->where('event_id', $eventId)))
            ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', $action))
            ->with([
                'registration' => fn ($query) => $query->select(['id', 'runner_id', 'event_id']),
                'registration.runner:id,name',
                'registration.event' => fn ($query) => $query->withTrashed()->select(['id', 'name']),
                'fromCategory' => fn ($query) => $query->select(['id', 'category_type_id']),
                'fromCategory.categoryType' => fn ($query) => $query->withTrashed()->select(['id', 'name', 'color']),
                'toCategory' => fn ($query) => $query->select(['id', 'category_type_id']),
                'toCategory.categoryType' => fn ($query) => $query->withTrashed()->select(['id', 'name', 'color']),
                'actor:id,name',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->cursorPaginate(
                min(
                    max((int) ($filters['per_page'] ?? config('registration_logs.default_per_page')), 1),
                    (int) config('registration_logs.max_per_page')
                ),
                ['*'],
                'cursor',
                $filters['cursor'] ?? null
            );
    }
}
