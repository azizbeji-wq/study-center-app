<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class CheckDeveloperSessionTimeout
{
    /**
     * Expire developer role API tokens after 30 minutes of inactivity.
     * Runs before auth:sanctum so last_used_at has not been refreshed yet.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();
        if (! $bearer) {
            return $next($request);
        }

        $token = PersonalAccessToken::findToken($bearer);
        if (! $token) {
            return $next($request);
        }

        $user = $token->tokenable;
        if ($user && strtolower((string) ($user->role ?? '')) === 'developer') {
            $lastActivity = $token->last_used_at ?? $token->created_at;
            $maxIdleMinutes = (int) config('dev.session_timeout_minutes', 30);

            if ($lastActivity && Carbon::parse($lastActivity)->lt(now()->subMinutes($maxIdleMinutes))) {
                $token->delete();

                return response()->json([
                    'message' => 'Session expirée après 30 minutes d\'inactivité. Veuillez vous reconnecter.',
                ], 401);
            }
        }

        return $next($request);
    }
}
