<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class ErrorHandlerMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            return $next($request);
        } catch (HttpResponseException $e) {
            // Tangkap semua HTTP Exception (termasuk error validasi 422 dari ApiRequest)
            $statusCode = $e->getResponse()->getStatusCode();

            if ($statusCode === 422) {
                Log::warning('API Validation Failed', [
                    'path' => $request->path(),
                ]);
            } else {
                Log::warning('API HTTP Exception', [
                    'path'   => $request->path(),
                    'status' => $statusCode,
                ]);
            }

            throw $e;
        } catch (\Throwable $e) {
            $user = $request->user();
            $action = $request->route() ? $request->route()->getActionName() : 'UnknownAction';

            Log::error("Unhandled Exception in {$action}", [
                'user_id' => $user->id ?? null,
                'path'    => $request->fullUrl(),
                'method'  => $request->method(),
                'error'   => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Terjadi kesalahan pada server.',
                'error'   => config('app.debug') ? $e->getMessage() : 'Internal Server Error',
            ], 500);
        }
    }
}