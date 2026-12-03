<?php

namespace App\Http\Middleware\web;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        if (! Auth::check()) {
            return $next($request);
        }

        return match (Auth::user()->role) {
            UserRole::SuperAdmin->value => redirect()->route('superadmin.overview'),
            UserRole::Admin->value => redirect()->route('admin.overview'),
            UserRole::Runner->value => redirect()->route('runner'),
            default => redirect()->route('home'),
        };
    }
}
