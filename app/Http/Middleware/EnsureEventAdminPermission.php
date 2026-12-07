<?php

namespace App\Http\Middleware;

use App\Enums\EventRole;
use App\Models\Category;
use App\Models\CategoryChangeRequest;
use App\Models\EventAdmin;
use App\Models\RefundRequest;
use App\Models\Registration;
use App\Models\Transaction;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EnsureEventAdminPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): mixed
    {
        $eventId = $this->resolveEventId($request);
        $adminId = $request->user()?->id;

        // Superadmin mengelola semua event tanpa perlu terdaftar sebagai admin event.
        if ($request->user()?->hasRole('superadmin')
            || ($request->user()?->hasRole('runner') && $request->isMethod('GET')
                && ($request->is('api/change-requests')
                    || $request->is('api/registrations/*')
                    || $request->is('api/transactions/*')
                    || $request->is('api/refund-requests/*')))) {
            return $next($request);
        }

        if (! $adminId) {
            return response()->json([
                'message' => 'Unauthorized or missing event ID',
            ], 403);
        }

        if (! $eventId && $request->route('id')) {
            return response()->json([
                'message' => 'Event atau resource tidak ditemukan',
            ], 404);
        }

        // Mencegah query berulang jika dipanggil berkali-kali dalam 1 request
        $hasPermission = once(fn () => EventAdmin::query()
            ->where('admin_id', $adminId)
            ->when($eventId, fn ($query) => $query->where('event_id', $eventId))
            ->whereIn('permission', $permissions)
            ->exists());

        if (! $hasPermission) {
            Log::warning('Unauthorized event modification attempt', [
                'eventId' => $eventId,
                'adminId' => $adminId,
                'permissions' => $permissions,
                'method' => $request->method(),
            ]);

            return response()->json([
                'message' => 'Admin tidak memiliki izin untuk mengedit event',
            ], 403);
        }

        return $next($request);
    }

    // Tambahkan method ini di dalam EnsureEventAdminPermission
    public static function has(EventRole ...$roles): string
    {
        $values = array_map(fn (EventRole $role) => $role->value, $roles);

        return static::class.':'.implode(',', $values);
    }

    private function resolveEventId(Request $request): ?string
    {
        // Jika ada {id} di route, event_id dari body/query diabaikan agar izin tidak dicek ke event lain.
        $eventId = $request->route('event_id')
            ?? ($request->route('id') ? null : $request->input('event_id'));

        if ($request->route('id')) {
            $resourceId = $request->route('id');

            if ($request->is('api/registrations/*')) {
                $eventId = Registration::query()->whereKey($resourceId)->value('event_id');
            } elseif ($request->is('api/transactions/*')) {
                $eventId = Transaction::query()
                    ->whereKey($resourceId)
                    ->with('registration')
                    ->first()?->registration?->event_id;
            } elseif ($request->is('api/change-requests/*')) {
                $eventId = CategoryChangeRequest::query()
                    ->whereKey($resourceId)
                    ->with('registration')
                    ->first()?->registration?->event_id;
            } elseif ($request->is('api/refund-requests/*')) {
                $eventId = RefundRequest::query()
                    ->whereKey($resourceId)
                    ->with('registration')
                    ->first()?->registration?->event_id;
            } elseif ($request->is('api/categories/*')) {
                $eventId = Category::query()->whereKey($resourceId)->value('event_id');
            } else {
                $eventId ??= $resourceId;
            }
        }

        return $eventId;
    }
}
