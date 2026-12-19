<?php

namespace App\Http\Middleware;

use App\Models\AppSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class CheckMaintenance
{
    private const EXCLUDED_PATHS = [
        'up',
        'api/system/status',
        'api/login',
        'api/login/verify',
        'api/login/resend',
        'api/logout',
        'api/auth/providers',
        'api/auth/google',
        'api/auth/facebook',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $path = ltrim($request->path(), '/');

        if (in_array($path, self::EXCLUDED_PATHS, true)) {
            return $next($request);
        }

        try {
            if (! Schema::hasTable('app_settings')) {
                return $next($request);
            }

            $maintenance = AppSetting::getMaintenance();
        } catch (Throwable) {
            // Fail open if app_settings cannot be read (e.g. DB error)
            return $next($request);
        }

        if (! $maintenance['enabled']) {
            return $next($request);
        }

        // Allow logged-in developer role through maintenance
        $user = $request->user() ?? auth('sanctum')->user();
        if ($user && strtolower((string) $user->role) === 'developer') {
            return $next($request);
        }

        return response()->json([
            'maintenance' => true,
            'message' => $maintenance['message'] ?? 'Maintenance en cours. Merci de réessayer dans quelques instants.',
        ], 503);
    }
}
