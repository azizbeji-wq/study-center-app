<?php

namespace App\Services;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CenterCache
{
    public const TTL_SECONDS = 45;

    private static int $suppressedDepth = 0;

    /** @var array<string, bool> */
    private static array $pendingCenters = [];

    public static function resolveCenterId(?Request $request = null, ?int $explicitCenterId = null): int|string
    {
        if ($explicitCenterId !== null) {
            return $explicitCenterId;
        }

        $user = $request?->user() ?? (auth()->hasUser() ? auth()->user() : null);

        if ($user && $user->role !== 'developer' && $user->center_id !== null) {
            return (int) $user->center_id;
        }

        return 'global';
    }

    public static function remember(int|string $centerId, string $segment, Closure $callback, int $ttlSeconds = self::TTL_SECONDS): mixed
    {
        $version = self::version($centerId);
        $key = "center:{$centerId}:v{$version}:{$segment}";

        return Cache::remember($key, now()->addSeconds($ttlSeconds), $callback);
    }

    public static function invalidate(int|string|null $centerId): void
    {
        $resolved = $centerId !== null ? (int) $centerId : 'global';

        if (self::$suppressedDepth > 0) {
            self::$pendingCenters[(string) $resolved] = true;
            return;
        }

        self::bumpVersion($resolved);
    }

    public static function withoutInvalidation(Closure $callback): mixed
    {
        self::$suppressedDepth++;

        try {
            return $callback();
        } finally {
            self::$suppressedDepth--;

            if (self::$suppressedDepth === 0 && !empty(self::$pendingCenters)) {
                $centers = array_keys(self::$pendingCenters);
                self::$pendingCenters = [];

                foreach ($centers as $centerId) {
                    self::bumpVersion($centerId === 'global' ? 'global' : (int) $centerId);
                }
            }
        }
    }

    private static function versionKey(int|string $centerId): string
    {
        return "center_cache_ver:{$centerId}";
    }

    private static function version(int|string $centerId): int
    {
        return (int) Cache::get(self::versionKey($centerId), 1);
    }

    private static function bumpVersion(int|string $centerId): void
    {
        $key = self::versionKey($centerId);
        $next = self::version($centerId) + 1;
        Cache::forever($key, $next);
    }
}
