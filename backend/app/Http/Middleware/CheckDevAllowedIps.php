<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckDevAllowedIps
{
    /**
     * Restrict access to /api/dev/* based on DEV_ALLOWED_IPS (comma-separated).
     * When DEV_ALLOWED_IPS is empty or unset, no IP filtering is applied.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $raw = (string) config('dev.allowed_ips', '');
        $allowed = array_values(array_filter(
            array_map('trim', explode(',', $raw)),
            fn (string $ip) => $ip !== ''
        ));

        if (! empty($allowed) && ! in_array($request->ip(), $allowed, true)) {
            return response()->json([
                'message' => 'Accès refusé : adresse IP non autorisée pour l\'espace Support technique.',
            ], 403);
        }

        return $next($request);
    }
}
