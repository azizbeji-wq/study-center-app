<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Payment;
use App\Models\PaymentAuditLog;
use App\Services\CenterCache;
use App\Services\TeacherPayoutService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $isDirector = $request->user() && $request->user()->role === 'director';
        $centerId = CenterCache::resolveCenterId($request);
        $roleKey = $isDirector ? 'director' : 'staff';

        $payload = CenterCache::remember(
            $centerId,
            "dashboard_stats:{$roleKey}",
            function () use ($isDirector, $request) {
                // Même période par défaut que la comptabilité (12 derniers mois inclusifs)
                $now = now();
                $periodStart = $now->copy()->subMonths(11)->startOfMonth();
                $periodEnd = $now->copy()->endOfMonth();

                $totalStudents = Student::count();
                $activeStudents = Student::where('status', 'active')->count();
                $totalTeachers = Teacher::count();
                $totalRevenue = Payment::where('status', 'paid')
                    ->whereDate('date', '>=', $periodStart->toDateString())
                    ->whereDate('date', '<=', $periodEnd->toDateString())
                    ->sum('amount');
                $pendingPayments = Payment::where('status', 'pending')
                    ->where('amount', '>', 0)
                    ->count();
                $weeklyLessons = Teacher::sum('weekly_lessons');

                // Top teachers list (sans N+1)
                $payoutService = app(TeacherPayoutService::class);
                $teachers = Teacher::with([
                    'enrollments:id,teacher_id,student_id,price_per_month',
                    'user:id,role',
                ])->get();

                $attendanceStudentIdsByTeacher = Attendance::whereIn('teacher_id', $teachers->pluck('id'))
                    ->select(['teacher_id', 'student_id'])
                    ->distinct()
                    ->get()
                    ->groupBy('teacher_id')
                    ->map(fn ($rows) => $rows->pluck('student_id')->all());

                $topTeachers = $teachers->map(function ($t) use ($isDirector, $payoutService, $request, $attendanceStudentIdsByTeacher) {
                    $formatted = $payoutService->formatTeacher(
                        $t,
                        $request,
                        $attendanceStudentIdsByTeacher->get($t->id, [])
                    );

                    $item = [
                        'id' => $formatted['id'],
                        'name' => $formatted['name'],
                        'subject' => $formatted['subject'],
                        'students' => $formatted['studentCount'] ?? 0,
                        'lessons' => $formatted['weeklyLessons'] ?? 0,
                    ];

                    if ($isDirector) {
                        $item['monthly_gross_revenue'] = $formatted['monthly_gross_revenue'] ?? 0.0;
                        $item['teacher_share'] = $formatted['teacher_share'] ?? 0.0;
                        $item['center_share'] = $formatted['center_share'] ?? 0.0;
                        $item['remuneration_type'] = $formatted['remuneration_type'] ?? 'percentage';
                        $item['rate_percentage'] = $formatted['rate_percentage'] ?? 70.0;
                        $item['salary_per_lesson'] = $formatted['salary_per_lesson'] ?? 25.0;
                        $item['fixed_student_rate'] = $formatted['fixed_student_rate'] ?? 15.0;
                        $item['center_fixed_per_student'] = $formatted['center_fixed_per_student'] ?? 20.0;
                    }

                    return $item;
                })->values()->all();

                // Recent activity with user attribution
                $activities = [];

                // 1. Fetch from dedicated ActivityLog table
                $logs = \App\Models\ActivityLog::latest()->take(10)->get();
                foreach ($logs as $l) {
                    $activities[] = [
                        'id'        => 'act_' . $l->id,
                        'type'      => $l->type,
                        'action'    => $l->action,
                        'message'   => $l->message,
                        'user_name' => $l->user_name ?: 'Directeur',
                        'user_role' => $l->user_role ?: 'director',
                        'time'      => $l->created_at ? $l->created_at->locale('fr')->diffForHumans() : 'Récemment',
                        'timestamp' => $l->created_at ? $l->created_at->timestamp : 0,
                    ];
                }

                // 2. If activity_logs is sparse, supplement with payments and students, ensuring user_name is ALWAYS attached
                if (count($activities) < 5) {
                    $defaultDirectorName = \App\Models\User::where('role', 'director')->value('name') ?? 'Directeur Fondateur';

                    $recentPayments = Payment::select(['id', 'amount', 'student_name', 'status', 'created_at'])
                        ->latest()
                        ->take(4)
                        ->get();
                    $auditsByPaymentId = PaymentAuditLog::whereIn('payment_id', $recentPayments->pluck('id'))
                        ->select(['payment_id', 'user_name', 'user_role'])
                        ->get()
                        ->keyBy('payment_id');

                    foreach ($recentPayments as $p) {
                        $audit = $auditsByPaymentId->get($p->id);
                        $userName = $audit?->user_name ?: $defaultDirectorName;
                        $userRole = $audit?->user_role ?: 'director';
                        $statusLabel = $p->status === 'paid' ? 'reçu' : ($p->status === 'pending' ? 'en attente' : 'en retard');

                        $activities[] = [
                            'id'        => 'p_' . $p->id,
                            'type'      => 'payment',
                            'action'    => 'created',
                            'message'   => "Paiement de {$p->amount} TND pour {$p->student_name} ({$statusLabel})",
                            'user_name' => $userName,
                            'user_role' => $userRole,
                            'time'      => $p->created_at ? $p->created_at->locale('fr')->diffForHumans() : 'Récemment',
                            'timestamp' => $p->created_at ? $p->created_at->timestamp : 0,
                        ];
                    }

                    $recentStudents = Student::select(['id', 'name', 'level', 'created_at'])
                        ->latest()
                        ->take(3)
                        ->get();
                    foreach ($recentStudents as $s) {
                        $activities[] = [
                            'id'        => 's_' . $s->id,
                            'type'      => 'student',
                            'action'    => 'created',
                            'message'   => "Nouvel élève inscrit : {$s->name} ({$s->level})",
                            'user_name' => $defaultDirectorName,
                            'user_role' => 'director',
                            'time'      => $s->created_at ? $s->created_at->locale('fr')->diffForHumans() : 'Récemment',
                            'timestamp' => $s->created_at ? $s->created_at->timestamp : 0,
                        ];
                    }
                }

                // Sort activities by timestamp desc
                usort($activities, function ($a, $b) {
                    return $b['timestamp'] - $a['timestamp'];
                });

                // Deduplicate and take top 8
                $uniqueActivities = [];
                $seen = [];
                foreach ($activities as $act) {
                    $key = $act['message'] . '_' . $act['timestamp'];
                    if (!isset($seen[$key])) {
                        $seen[$key] = true;
                        $uniqueActivities[] = $act;
                    }
                    if (count($uniqueActivities) >= 8) break;
                }

                return [
                    'stats' => [
                        'totalStudents' => $totalStudents,
                        'activeStudents' => $activeStudents,
                        'totalTeachers' => $totalTeachers,
                        'totalRevenue' => $totalRevenue,
                        'pendingPayments' => $pendingPayments,
                        'weeklyLessons' => $weeklyLessons,
                        'period' => '12months',
                        'periodStart' => $periodStart->toDateString(),
                        'periodEnd' => $periodEnd->toDateString(),
                    ],
                    'topTeachers' => $topTeachers,
                    'recentActivity' => $uniqueActivities,
                ];
            }
        );

        return response()->json($payload);
    }
}
