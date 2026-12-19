<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class CheckDeveloperSessionTimeout
{
    /**
     * Expire developer role API tokens after 30 minutes of inactivity.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && strtolower((string) $user->role) === 'developer') {
            $token = $user->currentAccessToken();

            if ($token && method_exists($token, 'delete') && isset($token->id)) {
                $lastActivity = $token->last_used_at ?? $token->created_at;
                $maxIdleMinutes = (int) config('dev.session_timeout_minutes', 30);

                if ($lastActivity && Carbon::parse($lastActivity)->lt(now()->subMinutes($maxIdleMinutes))) {
                    $token->delete();

                    return response()->json([
                        'message' => 'Session expirée après 30 minutes d\'inactivité. Veuillez vous reconnecter.',
                    ], 401);
                }
            }
        }

        return $next($request);
    }
}
