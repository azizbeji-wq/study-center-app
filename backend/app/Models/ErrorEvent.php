<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ErrorEvent extends Model
{
    public const MAX_ROWS = 500;

    public $timestamps = false;

    protected $fillable = [
        'occurred_at',
        'exception_class',
        'message',
        'route',
        'user_id',
        'status_code',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
        'status_code' => 'integer',
    ];

    public static function sanitizeMessage(string $message): string
    {
        $sanitized = $message;

        // Scrub URLs with embedded credentials: scheme://user:pass@host
        $sanitized = preg_replace('/([a-z][a-z0-9+.\-]*:\/\/)[^\/\s:@]+:[^\/\s@]+@/i', '$1[REDACTED]@', $sanitized) ?? $sanitized;

        // Scrub Bearer / Basic tokens
        $sanitized = preg_replace('/\b(Bearer|Basic)\s+[A-Za-z0-9\-._~+\/=]+/i', '$1 [REDACTED]', $sanitized) ?? $sanitized;

        // Scrub key/value secrets (password, passwd, pwd, token, api_key, apikey, secret, db_password, authorization, key)
        $sanitized = preg_replace(
            '/\b(password|passwd|pwd|db_password|token|access_token|refresh_token|api[_\-]?key|secret|client_secret|authorization|x-goog-api-key)\b\s*([=:])\s*("[^"]*"|\'[^\']*\'|[^\s,;&)]+)/i',
            '$1$2[REDACTED]',
            $sanitized
        ) ?? $sanitized;

        // Scrub Google / Gemini style API keys (AIza...) and Sanctum-like tokens (1|abc...)
        $sanitized = preg_replace('/\bAIza[0-9A-Za-z_\-]{20,}\b/', '[REDACTED]', $sanitized) ?? $sanitized;
        $sanitized = preg_replace('/\bsk-[0-9A-Za-z_\-]{16,}\b/', '[REDACTED]', $sanitized) ?? $sanitized;
        $sanitized = preg_replace('/\b\d+\|[A-Za-z0-9]{20,}\b/', '[REDACTED]', $sanitized) ?? $sanitized;

        // Collapse whitespace and truncate to 300 chars
        $sanitized = trim(preg_replace('/\s+/', ' ', $sanitized) ?? $sanitized);

        return mb_substr($sanitized, 0, 300);
    }

    public static function recordFromException(Throwable $e): ?self
    {
        try {
            if (! Schema::hasTable('error_events')) {
                return null;
            }

            $request = app()->bound('request') ? app('request') : null;
            $route = null;
            $userId = null;

            if ($request) {
                $route = mb_substr((string) ($request->method() . ' /' . ltrim($request->path(), '/')), 0, 255);
                $user = $request->user();
                $userId = $user?->id;
            }

            $statusCode = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;

            $event = static::create([
                'occurred_at' => now(),
                'exception_class' => mb_substr(get_class($e), 0, 255),
                'message' => static::sanitizeMessage($e->getMessage() ?: get_class($e)),
                'route' => $route,
                'user_id' => $userId,
                'status_code' => $statusCode,
            ]);

            static::pruneToLimit(self::MAX_ROWS);

            return $event;
        } catch (Throwable) {
            return null;
        }
    }

    public static function pruneToLimit(int $limit = self::MAX_ROWS): void
    {
        $cutoffId = static::query()
            ->orderByDesc('id')
            ->skip($limit - 1)
            ->value('id');

        if ($cutoffId !== null) {
            static::query()->where('id', '<', $cutoffId)->delete();
        }
    }
}
