<?php

namespace App\Http\Controllers\Api\Dev;

use App\Http\Controllers\Controller;
use App\Models\ErrorEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class DevHealthController extends Controller
{
    public function health(): JsonResponse
    {
        // 1. Database ping + latency
        $dbStatus = 'ok';
        $dbLatencyMs = null;
        try {
            $start = hrtime(true);
            DB::select('SELECT 1');
            $dbLatencyMs = round((hrtime(true) - $start) / 1_000_000, 2);
        } catch (Throwable) {
            $dbStatus = 'error';
        }

        // 2. Cache write test (no lasting side effect)
        $cacheStatus = 'ok';
        $cacheKey = 'dev_health_probe_' . Str::random(12);
        try {
            Cache::put($cacheKey, 'ok', 10);
            $val = Cache::get($cacheKey);
            Cache::forget($cacheKey);
            if ($val !== 'ok') {
                $cacheStatus = 'warning';
            }
        } catch (Throwable) {
            $cacheStatus = 'error';
        }

        // 3. Storage write test (no lasting side effect)
        $storageStatus = 'ok';
        $probeFile = '.dev_health_probe_' . Str::random(12) . '.tmp';
        try {
            Storage::disk('local')->put($probeFile, 'ok');
            $read = Storage::disk('local')->get($probeFile);
            Storage::disk('local')->delete($probeFile);
            if ($read !== 'ok') {
                $storageStatus = 'warning';
            }
        } catch (Throwable) {
            $storageStatus = 'error';
        }

        // 4. Pending migrations (without executing them)
        $pendingMigrations = 0;
        $lastMigrationAt = null;
        try {
            $migrationFiles = glob(database_path('migrations/*.php')) ?: [];
            $allNames = array_map(fn ($p) => pathinfo($p, PATHINFO_FILENAME), $migrationFiles);
            $ran = Schema::hasTable('migrations')
                ? DB::table('migrations')->pluck('migration')->all()
                : [];
            $pendingMigrations = count(array_diff($allNames, $ran));

            if (Schema::hasTable('migrations')) {
                $lastRow = DB::table('migrations')->orderByDesc('batch')->orderByDesc('id')->first();
                if ($lastRow && preg_match('/^(\d{4}_\d{2}_\d{2}_\d{6})/', (string) $lastRow->migration, $m)) {
                    $lastMigrationAt = $m[1];
                }
            }
        } catch (Throwable) {
            $pendingMigrations = -1;
        }

        // 5. Gemini configured (never expose key, never auto-call)
        $geminiKey = (string) config('services.gemini.api_key', '');
        $geminiConfigured = $geminiKey !== '' && $geminiKey !== 'your_gemini_api_key_here';

        // 6. Last manual TiDB backup date (from app_settings)
        $lastBackupAt = null;
        $backupStale = false;
        try {
            if (Schema::hasTable('app_settings')) {
                $row = DB::table('app_settings')->where('key', 'last_backup_at')->first();
                if ($row) {
                    $decoded = json_decode((string) $row->value, true);
                    $lastBackupAt = is_array($decoded) ? ($decoded['date'] ?? null) : (is_string($decoded) ? $decoded : null);
                    if ($lastBackupAt) {
                        $backupStale = Carbon::parse($lastBackupAt)->lt(now()->subDays(7));
                    }
                }
            }
        } catch (Throwable) {
            $lastBackupAt = null;
        }

        // 7. Deployed version & runtime
        $commit = config('dev.git_commit');
        $version = is_string($commit) && trim($commit) !== '' ? substr(trim($commit), 0, 12) : 'inconnue';

        return response()->json([
            'database' => [
                'status' => $dbStatus,
                'latency_ms' => $dbLatencyMs,
            ],
            'cache' => [
                'status' => $cacheStatus,
            ],
            'storage' => [
                'status' => $storageStatus,
            ],
            'migrations' => [
                'pending_count' => $pendingMigrations,
                'last_applied' => $lastMigrationAt,
            ],
            'version' => [
                'commit' => $version,
                'env' => app()->environment(),
                'php' => PHP_VERSION,
                'laravel' => app()->version(),
            ],
            'gemini' => [
                'configured' => $geminiConfigured,
            ],
            'backup' => [
                'last_backup_at' => $lastBackupAt,
                'older_than_7_days' => $backupStale,
            ],
            'recent_errors_count' => Schema::hasTable('error_events') ? ErrorEvent::count() : 0,
            'checked_at' => now()->toISOString(),
        ]);
    }

    public function testGemini(Request $request): JsonResponse
    {
        $limiterKey = 'dev-gemini-test:' . ($request->user()?->id ?? $request->ip());

        if (RateLimiter::tooManyAttempts($limiterKey, 3)) {
            $seconds = RateLimiter::availableIn($limiterKey);
            return response()->json([
                'status' => 'rate_limited',
                'message' => "Limite atteinte (3 tests par heure). Réessayez dans {$seconds} secondes.",
            ], 429);
        }

        RateLimiter::hit($limiterKey, 3600);

        $apiKey = (string) config('services.gemini.api_key', '');
        if ($apiKey === '' || $apiKey === 'your_gemini_api_key_here') {
            return response()->json([
                'status' => 'not_configured',
                'configured' => false,
                'message' => 'Gemini n\'est pas configuré.',
            ], 200);
        }

        $model = (string) config('services.gemini.model', 'gemini-3.5-flash');
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');

        try {
            $start = hrtime(true);
            $response = Http::timeout(10)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'x-goog-api-key' => $apiKey,
                ])
                ->post("{$baseUrl}/models/{$model}:generateContent", [
                    'contents' => [
                        ['parts' => [['text' => 'ping']]],
                    ],
                    'generationConfig' => [
                        'maxOutputTokens' => 8,
                    ],
                ]);
            $latencyMs = round((hrtime(true) - $start) / 1_000_000, 2);

            if ($response->successful()) {
                return response()->json([
                    'status' => 'ok',
                    'configured' => true,
                    'http_status' => $response->status(),
                    'latency_ms' => $latencyMs,
                    'message' => 'Connexion Gemini opérationnelle.',
                ]);
            }

            return response()->json([
                'status' => 'error',
                'configured' => true,
                'http_status' => $response->status(),
                'latency_ms' => $latencyMs,
                'message' => "Réponse HTTP {$response->status()} de Gemini.",
            ], 200);
        } catch (Throwable) {
            return response()->json([
                'status' => 'error',
                'configured' => true,
                'message' => 'Impossible de joindre le service Gemini.',
            ], 200);
        }
    }

    public function errors(): JsonResponse
    {
        if (! Schema::hasTable('error_events')) {
            return response()->json([
                'data' => [],
                'current_page' => 1,
                'last_page' => 1,
                'total' => 0,
            ]);
        }

        $paginator = ErrorEvent::query()
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(25);

        return response()->json($paginator);
    }
}
