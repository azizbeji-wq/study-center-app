<?php

namespace App\Http\Controllers\Api\Dev;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PaymentAuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class DevAuditController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = 50;
        $page = max(1, (int) $request->query('page', 1));
        $from = $request->query('from');
        $to = $request->query('to');
        $userId = $request->query('user_id');
        $action = $request->query('action');
        $module = $request->query('module');

        $entries = collect();

        // 1. ActivityLog
        if (Schema::hasTable('activity_logs') && ($module === null || $module === '' || $module !== 'payment_audit')) {
            $q = ActivityLog::query();
            if ($from) {
                $q->whereDate('created_at', '>=', $from);
            }
            if ($to) {
                $q->whereDate('created_at', '<=', $to);
            }
            if ($userId !== null && $userId !== '') {
                $q->where('user_id', (int) $userId);
            }
            if ($action !== null && $action !== '') {
                $q->where('action', $action);
            }
            if ($module !== null && $module !== '') {
                $q->where('type', $module);
            }

            foreach ($q->orderByDesc('created_at')->orderByDesc('id')->limit(500)->get() as $row) {
                $entries->push([
                    'source' => 'activity_log',
                    'id' => (int) $row->id,
                    'user_id' => $row->user_id !== null ? (int) $row->user_id : null,
                    'user_role' => $row->user_role,
                    'module' => $row->type,
                    'action' => $row->action,
                    'description' => self::maskSensitive((string) $row->message),
                    'ip_address' => $row->ip_address,
                    'created_at' => $row->created_at?->toISOString(),
                ]);
            }
        }

        // 2. PaymentAuditLog
        if (Schema::hasTable('payment_audit_logs') && ($module === null || $module === '' || in_array($module, ['payment', 'payment_audit'], true))) {
            $pq = PaymentAuditLog::query();
            if ($from) {
                $pq->whereDate('created_at', '>=', $from);
            }
            if ($to) {
                $pq->whereDate('created_at', '<=', $to);
            }
            if ($userId !== null && $userId !== '') {
                $pq->where('user_id', (int) $userId);
            }
            if ($action !== null && $action !== '') {
                $pq->where('action', $action);
            }

            foreach ($pq->orderByDesc('created_at')->orderByDesc('id')->limit(500)->get() as $row) {
                $desc = "Paiement #{$row->payment_id} — action: {$row->action}";
                if ($row->amount !== null) {
                    $desc .= " ({$row->amount} TND)";
                }

                $entries->push([
                    'source' => 'payment_audit_log',
                    'id' => (int) $row->id,
                    'user_id' => $row->user_id !== null ? (int) $row->user_id : null,
                    'user_role' => $row->user_role,
                    'module' => 'payment',
                    'action' => $row->action,
                    'description' => self::maskSensitive($desc),
                    'ip_address' => $row->ip_address,
                    'created_at' => $row->created_at ? Carbon::parse($row->created_at)->toISOString() : null,
                ]);
            }
        }

        $sorted = $entries
            ->sortByDesc(fn (array $item) => $item['created_at'] ?? '')
            ->values();

        $total = $sorted->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $slice = $sorted->slice(($page - 1) * $perPage, $perPage)->values()->all();

        return response()->json([
            'data' => $slice,
            'current_page' => $page,
            'last_page' => $lastPage,
            'per_page' => $perPage,
            'total' => $total,
        ]);
    }

    public static function maskSensitive(string $text): string
    {
        // Mask email addresses
        $masked = preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', '[email masqué]', $text) ?? $text;

        // Mask phone numbers (Tunisian / international, 8+ digits with optional separators)
        $masked = preg_replace('/(?<!\d)(?:\+?\d[\d\s.\-]{6,}\d)(?!\d)/', '[téléphone masqué]', $masked) ?? $masked;

        return $masked;
    }
}
