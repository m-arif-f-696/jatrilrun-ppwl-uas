<?php

namespace App\Http\Middleware\web;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $role = $user->role instanceof UserRole
            ? $user->role->value
            : $user->role;

        return match ($role) {
            UserRole::SuperAdmin->value => redirect()->route('superadmin.overview'),
            UserRole::Admin->value => redirect()->route('admin.overview'),
            UserRole::Runner->value => redirect()->route('runner'),
            default => redirect()->route('home'),
        };
    }
}
