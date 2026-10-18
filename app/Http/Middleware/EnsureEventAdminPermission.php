<?php

namespace App\Http\Middleware;

use App\Enums\EventRole;
use App\Models\Category;
use App\Models\EventAdmin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EnsureEventAdminPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): mixed
    {
        $eventId = $request->route('id') ?? $request->input('event_id');
        $adminId = $request->user()?->id;

        if (! $eventId || ! $adminId) {
            return response()->json(['message' => 'Unauthorized or missing event ID'], 403);
        }

        if ($request->is('api/categories/*')) {
            $eventId = Category::query()->whereKey($eventId)->value('event_id');
        }

        if (! $eventId) {
            return response()->json(['message' => 'Event atau kategori tidak ditemukan'], 404);
        }

        // Mencegah query berulang jika dipanggil berkali-kali dalam 1 request
        $hasPermission = once(fn () => EventAdmin::query()
            ->where('event_id', $eventId)
            ->where('admin_id', $adminId)
            ->whereIn('permission', $permissions)
            ->exists()
        );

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
}
