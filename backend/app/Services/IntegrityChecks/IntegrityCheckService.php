<?php

namespace App\Services\IntegrityChecks;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class IntegrityCheckService
{
    /**
     * @return array<int, IntegrityCheckInterface>
     */
    public function all(): array
    {
        return [
            $this->studentsInGroupWithoutEnrollment(),
            $this->incompleteEnrollments(),
            $this->paymentReceiptIssues(),
            $this->orphanAttendances(),
            $this->activeDemoAccounts(),
            $this->monthlyClosingsMismatch(),
        ];
    }

    public function summary(): array
    {
        return array_map(function (IntegrityCheckInterface $check) {
            return [
                'id' => $check->id(),
                'title' => $check->title(),
                'severity' => $check->severity(),
                'description' => $check->description(),
                'status' => $check->status(),
                'count' => $check->count(),
            ];
        }, $this->all());
    }

    public function detail(string $checkId, int $limit = 50): ?array
    {
        foreach ($this->all() as $check) {
            if ($check->id() === $checkId) {
                return [
                    'id' => $check->id(),
                    'title' => $check->title(),
                    'severity' => $check->severity(),
                    'description' => $check->description(),
                    'status' => $check->status(),
                    'count' => $check->count(),
                    'sample' => $check->sample(min(50, max(1, $limit))),
                ];
            }
        }

        return null;
    }

    private function studentsInGroupWithoutEnrollment(): IntegrityCheckInterface
    {
        return new class implements IntegrityCheckInterface
        {
            public function id(): string { return 'students_in_group_without_enrollment'; }
            public function title(): string { return 'Élèves dans un groupe sans inscription'; }
            public function severity(): string { return 'high'; }
            public function description(): string { return 'Élèves rattachés à un groupe dans group_student sans aucune inscription correspondante dans student_subject_enrollments.'; }
            public function status(): string { return 'ok'; }

            private function baseQuery()
            {
                return DB::table('group_student as gs')
                    ->join('groups as g', 'g.id', '=', 'gs.group_id')
                    ->whereNull('g.deleted_at')
                    ->whereNotExists(function ($q) {
                        $q->select(DB::raw(1))
                            ->from('student_subject_enrollments as e')
                            ->whereColumn('e.student_id', 'gs.student_id')
                            ->where(function ($sub) {
                                $sub->whereColumn('e.group_name', 'g.name')
                                    ->orWhere(function ($subj) {
                                        $subj->whereNotNull('g.subject_id')
                                            ->whereColumn('e.subject_id', 'g.subject_id');
                                    });
                            });
                    });
            }

            public function count(): int
            {
                if (! Schema::hasTable('group_student') || ! Schema::hasTable('student_subject_enrollments')) {
                    return 0;
                }

                return $this->baseQuery()->count();
            }

            public function sample(int $limit = 50): array
            {
                if (! Schema::hasTable('group_student') || ! Schema::hasTable('student_subject_enrollments')) {
                    return [];
                }

                return $this->baseQuery()
                    ->select('gs.student_id', 'gs.group_id', 'g.subject_id', 'g.teacher_id')
                    ->orderBy('gs.group_id')
                    ->orderBy('gs.student_id')
                    ->limit($limit)
                    ->get()
                    ->map(fn ($r) => [
                        'entity' => "student #{$r->student_id}",
                        'student_id' => (int) $r->student_id,
                        'group_id' => (int) $r->group_id,
                        'subject_id' => $r->subject_id !== null ? (int) $r->subject_id : null,
                        'teacher_id' => $r->teacher_id !== null ? (int) $r->teacher_id : null,
                    ])
                    ->all();
            }
        };
    }

    private function incompleteEnrollments(): IntegrityCheckInterface
    {
        return new class implements IntegrityCheckInterface
        {
            public function id(): string { return 'enrollments_incomplete'; }
            public function title(): string { return 'Inscriptions incomplètes'; }
            public function severity(): string { return 'high'; }
            public function description(): string { return 'Inscriptions sans enseignant, sans matière ou sans tarif renseigné.'; }
            public function status(): string { return 'ok'; }

            private function baseQuery()
            {
                return DB::table('student_subject_enrollments as e')
                    ->leftJoin('teachers as t', 't.id', '=', 'e.teacher_id')
                    ->where(function ($q) {
                        $q->whereNull('e.teacher_id')
                            ->orWhereNull('t.id')
                            ->orWhere(function ($s) {
                                $s->whereNull('e.subject_id')
                                    ->where(function ($sn) {
                                        $sn->whereNull('e.subject_name')
                                            ->orWhere('e.subject_name', '');
                                    });
                            })
                            ->orWhere(function ($p) {
                                $p->where(function ($pm) {
                                    $pm->whereNull('e.price_per_month')->orWhere('e.price_per_month', '<=', 0);
                                })->where(function ($ps) {
                                    $ps->whereNull('e.price_per_session')->orWhere('e.price_per_session', '<=', 0);
                                });
                            });
                    });
            }

            public function count(): int
            {
                if (! Schema::hasTable('student_subject_enrollments')) {
                    return 0;
                }

                return $this->baseQuery()->count();
            }

            public function sample(int $limit = 50): array
            {
                if (! Schema::hasTable('student_subject_enrollments')) {
                    return [];
                }

                return $this->baseQuery()
                    ->select(
                        'e.id',
                        'e.student_id',
                        'e.teacher_id',
                        't.id as existing_teacher_id',
                        'e.subject_id',
                        'e.subject_name',
                        'e.price_per_month',
                        'e.price_per_session'
                    )
                    ->orderBy('e.id')
                    ->limit($limit)
                    ->get()
                    ->map(function ($r) {
                        $missing = [];
                        if ($r->teacher_id === null || $r->existing_teacher_id === null) {
                            $missing[] = 'teacher';
                        }
                        if ($r->subject_id === null && trim((string) $r->subject_name) === '') {
                            $missing[] = 'subject';
                        }
                        if (((float) ($r->price_per_month ?? 0)) <= 0 && ((float) ($r->price_per_session ?? 0)) <= 0) {
                            $missing[] = 'price';
                        }

                        return [
                            'entity' => "enrollment #{$r->id}",
                            'enrollment_id' => (int) $r->id,
                            'student_id' => (int) $r->student_id,
                            'teacher_id' => $r->teacher_id !== null ? (int) $r->teacher_id : null,
                            'subject_id' => $r->subject_id !== null ? (int) $r->subject_id : null,
                            'missing' => $missing,
                        ];
                    })
                    ->all();
            }
        };
    }

    private function paymentReceiptIssues(): IntegrityCheckInterface
    {
        return new class implements IntegrityCheckInterface
        {
            private function hasReceiptColumn(): bool
            {
                return Schema::hasTable('payments') && Schema::hasColumn('payments', 'receipt_number');
            }

            public function id(): string { return 'payments_receipt_issues'; }
            public function title(): string { return 'Anomalies sur les numéros de reçu'; }
            public function severity(): string { return 'medium'; }

            public function description(): string
            {
                return $this->hasReceiptColumn()
                    ? 'Paiements sans numéro de reçu ou avec un numéro de reçu en double.'
                    : 'Non applicable : la colonne receipt_number n\'existe pas encore dans la table payments.';
            }

            public function status(): string
            {
                return $this->hasReceiptColumn() ? 'ok' : 'not_applicable';
            }

            private function duplicateReceiptNumbers(): array
            {
                return DB::table('payments')
                    ->whereNull('deleted_at')
                    ->whereNotNull('receipt_number')
                    ->where('receipt_number', '!=', '')
                    ->select('receipt_number')
                    ->groupBy('receipt_number')
                    ->havingRaw('COUNT(*) > 1')
                    ->pluck('receipt_number')
                    ->all();
            }

            public function count(): int
            {
                if (! $this->hasReceiptColumn()) {
                    return 0;
                }

                $duplicates = $this->duplicateReceiptNumbers();

                return DB::table('payments')
                    ->whereNull('deleted_at')
                    ->where(function ($q) use ($duplicates) {
                        $q->whereNull('receipt_number')
                            ->orWhere('receipt_number', '');
                        if (! empty($duplicates)) {
                            $q->orWhereIn('receipt_number', $duplicates);
                        }
                    })
                    ->count();
            }

            public function sample(int $limit = 50): array
            {
                if (! $this->hasReceiptColumn()) {
                    return [];
                }

                $duplicates = $this->duplicateReceiptNumbers();

                return DB::table('payments')
                    ->whereNull('deleted_at')
                    ->where(function ($q) use ($duplicates) {
                        $q->whereNull('receipt_number')
                            ->orWhere('receipt_number', '');
                        if (! empty($duplicates)) {
                            $q->orWhereIn('receipt_number', $duplicates);
                        }
                    })
                    ->select('id', 'student_id', 'receipt_number', 'status', 'month')
                    ->orderBy('id')
                    ->limit($limit)
                    ->get()
                    ->map(fn ($r) => [
                        'entity' => "payment #{$r->id}",
                        'payment_id' => (int) $r->id,
                        'student_id' => $r->student_id !== null ? (int) $r->student_id : null,
                        'receipt_number' => $r->receipt_number,
                        'issue' => ($r->receipt_number === null || $r->receipt_number === '') ? 'missing' : 'duplicate',
                        'month' => $r->month,
                    ])
                    ->all();
            }
        };
    }

    private function orphanAttendances(): IntegrityCheckInterface
    {
        return new class implements IntegrityCheckInterface
        {
            public function id(): string { return 'attendances_orphan'; }
            public function title(): string { return 'Présences orphelines'; }
            public function severity(): string { return 'medium'; }
            public function description(): string { return 'Lignes de présence dont l\'élève, l\'enseignant ou le groupe référencé n\'existe plus.'; }
            public function status(): string { return 'ok'; }

            private function baseQuery()
            {
                return DB::table('attendances as a')
                    ->leftJoin('students as s', function ($j) {
                        $j->on('s.id', '=', 'a.student_id');
                        if (Schema::hasColumn('students', 'deleted_at')) {
                            $j->whereNull('s.deleted_at');
                        }
                    })
                    ->leftJoin('teachers as t', function ($j) {
                        $j->on('t.id', '=', 'a.teacher_id');
                        if (Schema::hasColumn('teachers', 'deleted_at')) {
                            $j->whereNull('t.deleted_at');
                        }
                    })
                    ->leftJoin('groups as g', function ($j) {
                        $j->on('g.name', '=', 'a.group_name');
                        if (Schema::hasColumn('groups', 'deleted_at')) {
                            $j->whereNull('g.deleted_at');
                        }
                    })
                    ->where(function ($q) {
                        $q->whereNull('s.id')
                            ->orWhereNull('t.id')
                            ->orWhere(function ($gq) {
                                $gq->whereNotNull('a.group_name')
                                    ->where('a.group_name', '!=', '')
                                    ->whereNull('g.id');
                            });
                    });
            }

            public function count(): int
            {
                if (! Schema::hasTable('attendances')) {
                    return 0;
                }

                return $this->baseQuery()->count();
            }

            public function sample(int $limit = 50): array
            {
                if (! Schema::hasTable('attendances')) {
                    return [];
                }

                return $this->baseQuery()
                    ->select(
                        'a.id',
                        'a.student_id',
                        'a.teacher_id',
                        'a.session_date',
                        's.id as existing_student_id',
                        't.id as existing_teacher_id',
                        'a.group_name',
                        'g.id as existing_group_id'
                    )
                    ->orderBy('a.id')
                    ->limit($limit)
                    ->get()
                    ->map(function ($r) {
                        $issues = [];
                        if ($r->existing_student_id === null) {
                            $issues[] = 'student_missing';
                        }
                        if ($r->existing_teacher_id === null) {
                            $issues[] = 'teacher_missing';
                        }
                        if ($r->group_name !== null && $r->group_name !== '' && $r->existing_group_id === null) {
                            $issues[] = 'group_missing';
                        }

                        return [
                            'entity' => "attendance #{$r->id}",
                            'attendance_id' => (int) $r->id,
                            'student_id' => $r->student_id !== null ? (int) $r->student_id : null,
                            'teacher_id' => $r->teacher_id !== null ? (int) $r->teacher_id : null,
                            'session_date' => $r->session_date,
                            'issues' => $issues,
                        ];
                    })
                    ->all();
            }
        };
    }

    private function activeDemoAccounts(): IntegrityCheckInterface
    {
        return new class implements IntegrityCheckInterface
        {
            public function id(): string { return 'demo_accounts_active'; }
            public function title(): string { return 'Comptes de démonstration actifs'; }
            public function severity(): string { return 'high'; }
            public function description(): string { return 'Comptes utilisateurs actifs dont l\'adresse e-mail se termine par @studycenter.com (sans afficher l\'e-mail).'; }
            public function status(): string { return 'ok'; }

            private function baseQuery()
            {
                return DB::table('users')
                    ->where('is_active', true)
                    ->whereRaw('LOWER(email) LIKE ?', ['%@studycenter.com']);
            }

            public function count(): int
            {
                return $this->baseQuery()->count();
            }

            public function sample(int $limit = 50): array
            {
                return $this->baseQuery()
                    ->select('id', 'role', 'is_active')
                    ->orderBy('id')
                    ->limit($limit)
                    ->get()
                    ->map(fn ($r) => [
                        'entity' => "user #{$r->id}",
                        'user_id' => (int) $r->id,
                        'role' => $r->role,
                        'is_active' => (bool) $r->is_active,
                    ])
                    ->all();
            }
        };
    }

    private function monthlyClosingsMismatch(): IntegrityCheckInterface
    {
        return new class implements IntegrityCheckInterface
        {
            public function id(): string { return 'monthly_closings_mismatch'; }
            public function title(): string { return 'Écarts sur les mois clôturés'; }
            public function severity(): string { return 'high'; }
            public function description(): string { return 'Mois clôturés dont total_revenue ou total_expenses diverge de la somme actuelle des paiements payés et des dépenses du mois.'; }
            public function status(): string { return 'ok'; }

            private function findMismatches(): array
            {
                if (! Schema::hasTable('monthly_closings') || ! Schema::hasTable('payments') || ! Schema::hasTable('expenses')) {
                    return [];
                }

                $closings = DB::table('monthly_closings')
                    ->where('is_closed', true)
                    ->orderByDesc('month')
                    ->get();

                $mismatches = [];
                foreach ($closings as $c) {
                    if (! preg_match('/^(\d{4})-(\d{2})$/', (string) $c->month, $m)) {
                        continue;
                    }
                    $year = (int) $m[1];
                    $month = (int) $m[2];

                    $computedRevenue = (float) DB::table('payments')
                        ->whereNull('deleted_at')
                        ->where('status', 'paid')
                        ->whereYear('date', $year)
                        ->whereMonth('date', $month)
                        ->sum('amount');

                    $computedExpenses = (float) DB::table('expenses')
                        ->whereNull('deleted_at')
                        ->whereYear('date', $year)
                        ->whereMonth('date', $month)
                        ->sum('amount');

                    $revDiff = abs((float) $c->total_revenue - $computedRevenue);
                    $expDiff = abs((float) $c->total_expenses - $computedExpenses);

                    if ($revDiff > 0.01 || $expDiff > 0.01) {
                        $mismatches[] = [
                            'entity' => "closing #{$c->id}",
                            'closing_id' => (int) $c->id,
                            'month' => $c->month,
                            'recorded_revenue' => round((float) $c->total_revenue, 2),
                            'computed_revenue' => round($computedRevenue, 2),
                            'recorded_expenses' => round((float) $c->total_expenses, 2),
                            'computed_expenses' => round($computedExpenses, 2),
                        ];
                    }
                }

                return $mismatches;
            }

            public function count(): int
            {
                return count($this->findMismatches());
            }

            public function sample(int $limit = 50): array
            {
                return array_slice($this->findMismatches(), 0, $limit);
            }
        };
    }
}
