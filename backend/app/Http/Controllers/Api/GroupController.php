<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Group;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\GroupEnrollmentService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class GroupController extends Controller
{
    public function __construct(private readonly GroupEnrollmentService $enrollmentService)
    {
    }

    /**
     * Lister les groupes avec effectifs et détails.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Group::select(['id', 'name', 'level', 'subject', 'subject_id', 'teacher_id', 'user_id', 'max_capacity', 'notes'])
            ->with([
                'subject:id,name,slug,default_price_per_session',
                'teacher:id,name,user_id,subject',
            ])
            ->withCount('students')
            ->orderBy('name');

        if ($request->user() && $request->user()->role === 'teacher') {
            $userId = $request->user()->id;
            $teacherId = $request->user()->teacher?->id;
            $query->where(function ($q) use ($userId, $teacherId) {
                $q->where('user_id', $userId);
                if ($teacherId) {
                    $q->orWhere('teacher_id', $teacherId);
                }
            });
        }

        $groupModels = $query->get();

        // Précharge en une seule requête les enseignants éventuellement référencés par user_id (évite N+1)
        $unresolvedTeacherIds = $groupModels
            ->filter(fn (Group $g) => $g->teacher_id && !$g->getRelation('teacher'))
            ->pluck('teacher_id')
            ->unique()
            ->values();

        $fallbackTeachersByUserId = $unresolvedTeacherIds->isNotEmpty()
            ? Teacher::whereIn('user_id', $unresolvedTeacherIds)
                ->select(['id', 'name', 'user_id', 'subject'])
                ->get()
                ->keyBy('user_id')
            : collect();

        $missingSubjectNames = $groupModels
            ->filter(fn (Group $g) => !$g->subject_id && !empty($g->getAttributes()['subject'] ?? null))
            ->map(fn (Group $g) => trim((string) $g->getAttributes()['subject']))
            ->filter()
            ->unique()
            ->values();

        $fallbackSubjects = $missingSubjectNames->isNotEmpty()
            ? Subject::whereIn('name', $missingSubjectNames)
                ->orWhereIn('slug', $missingSubjectNames->map(fn ($name) => Subject::normalizeSlug($name)))
                ->select(['id', 'name', 'slug', 'default_price_per_session'])
                ->get()
            : collect();

        $groups = $groupModels->map(function (Group $g) use ($fallbackTeachersByUserId, $fallbackSubjects) {
            if ($g->teacher_id && !$g->getRelation('teacher') && $fallbackTeachersByUserId->has($g->teacher_id)) {
                $g->setRelation('teacher', $fallbackTeachersByUserId->get($g->teacher_id));
            }

            if (!$g->subject_id && !$g->getRelation('subject')) {
                $rawSubject = trim((string) ($g->getAttributes()['subject'] ?? ''));
                if ($rawSubject !== '') {
                    $slug = Subject::normalizeSlug($rawSubject);
                    $matched = $fallbackSubjects->first(
                        fn (Subject $s) => $s->name === $rawSubject || $s->slug === $slug
                    );
                    if ($matched) {
                        $g->setRelation('subject', $matched);
                    }
                }
            }

            return $this->formatGroup($g);
        });

        return response()->json($groups);
    }

    /**
     * Créer un nouveau groupe pédagogique.
     */
    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Group::class);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'level' => 'nullable|string|max:100',
            'subject' => 'nullable|string|max:100',
            'subject_id' => 'nullable|exists:subjects,id',
            'teacher_id' => 'nullable|integer',
            'max_capacity' => 'nullable|integer|min:1',
            'notes' => 'nullable|string|max:500',
        ], [
            'name.required' => 'Le nom du groupe est obligatoire.',
        ]);

        $user = $request->user();

        // Enregistrer le créateur
        $validated['user_id'] = $user?->id;

        // Déterminer le teacher_id réel
        if (!empty($validated['teacher_id'])) {
            $validated['teacher_id'] = $this->resolveTeacherIdInput($validated['teacher_id']);
        } elseif ($user && $user->role === 'teacher') {
            $linkedTeacher = $user->teacher ?? Teacher::where('user_id', $user->id)->orWhere('email', $user->email)->first();
            $validated['teacher_id'] = $linkedTeacher ? $linkedTeacher->id : $user->id;
        } else {
            $validated['teacher_id'] = null;
        }

        // Associer la matière correspondante
        $subjectText = $validated['subject'] ?? null;
        if (!empty($validated['subject']) && empty($validated['subject_id'])) {
            $subjectModel = Subject::where('name', $validated['subject'])
                ->orWhere('slug', Subject::normalizeSlug($validated['subject']))
                ->first();
            if ($subjectModel) {
                $validated['subject_id'] = $subjectModel->id;
            }
        } elseif (!empty($validated['subject_id']) && empty($validated['subject'])) {
            $subjectModel = Subject::find($validated['subject_id']);
            if ($subjectModel) {
                $validated['subject'] = $subjectModel->name;
                $subjectText = $subjectModel->name;
            }
        }

        // Sécurité runtime : si la colonne 'subject' n'existe pas encore dans la table groups en base
        if (!\Illuminate\Support\Facades\Schema::hasColumn('groups', 'subject')) {
            unset($validated['subject']);
        }

        $group = Group::create($validated);

        if ($user) {
            ActivityLog::record(
                $user,
                'group',
                'group_created',
                "Création du groupe {$group->name}",
                ['group_id' => $group->id, 'teacher_id' => $group->teacher_id],
                $request->ip()
            );
        }

        $groupData = $group->load(['subject', 'teacher'])->loadCount('students');
        $formatted = $this->formatGroup($groupData);

        return response()->json([
            'message' => "Le groupe {$group->name} a été créé avec succès.",
            'group' => $formatted,
            'id' => $group->id,
            'name' => $group->name,
            'level' => $group->level,
            'subject' => $subjectText ?: $formatted['subject_name'],
            'subject_name' => $formatted['subject_name'],
            'teacher_id' => $group->teacher_id,
            'default_price_per_session' => $formatted['default_price_per_session'],
        ], 201);
    }

    /**
     * Afficher les détails d'un groupe et la liste de ses élèves inscrits.
     */
    public function show($id): JsonResponse
    {
        $group = Group::with(['subject', 'teacher', 'students'])
            ->withCount('students')
            ->findOrFail($id);

        return response()->json($this->formatGroup($group));
    }

    /**
     * Mettre à jour un groupe existant.
     */
    public function update(Request $request, $id): JsonResponse
    {
        $group = $this->resolveGroupModel($id);
        Gate::authorize('update', $group);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:100',
            'level' => 'sometimes|required|string|max:100',
            'subject' => 'nullable|string|max:100',
            'subject_id' => 'nullable|exists:subjects,id',
            'teacher_id' => 'nullable|integer',
            'max_capacity' => 'nullable|integer|min:1|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        if (array_key_exists('teacher_id', $validated)) {
            $validated['teacher_id'] = !empty($validated['teacher_id'])
                ? $this->resolveTeacherIdInput($validated['teacher_id'])
                : null;
        }

        if (!empty($validated['subject']) && empty($validated['subject_id'])) {
            $subjectModel = Subject::where('name', $validated['subject'])
                ->orWhere('slug', Subject::normalizeSlug($validated['subject']))
                ->first();
            if ($subjectModel) {
                $validated['subject_id'] = $subjectModel->id;
            }
        } elseif (!empty($validated['subject_id']) && empty($validated['subject'])) {
            $subjectModel = Subject::find($validated['subject_id']);
            if ($subjectModel) {
                $validated['subject'] = $subjectModel->name;
            }
        }

        if (!\Illuminate\Support\Facades\Schema::hasColumn('groups', 'subject')) {
            unset($validated['subject']);
        }

        $oldName = $group->name;
        $group->update($validated);

        // Si le nom du groupe a changé, répercuter sur schedule_items et élèves si nécessaire
        if (!empty($validated['name']) && $validated['name'] !== $oldName) {
            \App\Models\ScheduleItem::where('group_name', $oldName)->update(['group_name' => $validated['name']]);
            Student::where('group_name', $oldName)->update(['group_name' => $validated['name']]);
        }

        if ($request->user()) {
            ActivityLog::record(
                $request->user(),
                'group',
                'group_updated',
                "Modification du groupe {$group->name}",
                ['group_id' => $group->id],
                $request->ip()
            );
        }

        $groupData = $group->load(['subject', 'teacher', 'students'])->loadCount('students');

        return response()->json([
            'message' => "Le groupe {$group->name} a été mis à jour avec succès.",
            'group' => $this->formatGroup($groupData),
        ]);
    }

    /**
     * Supprimer un groupe.
     */
    public function destroy(Request $request, $id): JsonResponse
    {
        $group = $this->resolveGroupModel($id);
        Gate::authorize('delete', $group);
        $name = $group->name;

        // Détacher les élèves de la table pivot
        $group->students()->detach();

        // Détacher le nom de groupe dans les créneaux d'emploi du temps
        \App\Models\ScheduleItem::where('group_name', $name)->update(['group_name' => null]);

        $group->delete();

        if ($request->user()) {
            ActivityLog::record(
                $request->user(),
                'group',
                'group_deleted',
                "Suppression du groupe {$name}",
                ['group_name' => $name],
                $request->ip()
            );
        }

        return response()->json([
            'message' => "Le groupe {$name} a été supprimé avec succès.",
        ]);
    }

    /**
     * Attacher un élève existant à un groupe (avec validation et prévention des doublons).
     *
     * @param Request $request
     * @param int|string $groupId
     * @return JsonResponse
     */
    /**
     * Recherche le groupe par identifiant numérique ou nom.
     */
    protected function resolveGroupModel($groupId): Group
    {
        $group = is_numeric($groupId)
            ? Group::find((int) $groupId)
            : Group::where('name', $groupId)->first();

        if (!$group && is_string($groupId)) {
            $group = Group::where('name', urldecode($groupId))->first();
        }

        if (!$group) {
            $group = Group::findOrFail($groupId);
        }

        return $group;
    }

    /**
     * Attacher un élève existant à un groupe (avec validation et prévention des doublons).
     *
     * @param Request $request
     * @param int|string $groupId
     * @return JsonResponse
     */
    public function attachStudent(Request $request, $groupId): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
        ], [
            'student_id.required' => 'L\'identifiant de l\'élève est obligatoire.',
            'student_id.integer' => 'L\'identifiant de l\'élève doit être un entier valide.',
            'student_id.exists' => 'Cet élève n\'existe pas dans la base de données.',
        ]);

        $group = $this->resolveGroupModel($groupId);
        $studentId = (int) $validated['student_id'];
        $student = Student::findOrFail($studentId);

        // 1. Prévention des doublons : vérifier si l'élève est déjà rattaché au groupe
        if ($group->students()->where('students.id', $studentId)->exists()) {
            return response()->json([
                'status' => 'warning',
                'message' => "L'élève {$student->name} est déjà inscrit dans le groupe {$group->name}.",
                'group' => [
                    'id' => $group->id,
                    'name' => $group->name,
                ],
                'student_id' => $studentId,
            ], 409);
        }

        // 2. Attacher l'élève au groupe et créer automatiquement l'inscription correspondante
        $enrollmentResult = DB::transaction(function () use ($group, $student, $studentId) {
            $group->students()->attach($studentId);
            $student->update(['group_name' => $group->name]);

            return $this->enrollmentService->ensureEnrollment($group, $student);
        });

        $enrollment = $enrollmentResult['enrollment'];
        $enrollmentCreated = $enrollmentResult['created'];

        // 3. Journal d'activité (si utilisateur authentifié)
        if ($request->user()) {
            $logMessage = $enrollmentCreated && $enrollment
                ? "Élève {$student->name} rattaché au groupe {$group->name} et inscrit en {$enrollment->subject_name}"
                : "Élève {$student->name} rattaché au groupe {$group->name}";

            ActivityLog::record(
                $request->user(),
                'group',
                'student_attached',
                $logMessage,
                [
                    'group_id' => $group->id,
                    'student_id' => $student->id,
                    'enrollment_created' => $enrollmentCreated,
                    'enrollment_id' => $enrollment?->id,
                ],
                $request->ip()
            );
        }

        $message = $enrollmentCreated && $enrollment
            ? "L'élève {$student->name} a été ajouté au groupe {$group->name} et inscrit en {$enrollment->subject_name} ({$enrollment->price_per_session} TND/séance)."
            : "L'élève {$student->name} a été rattaché avec succès au groupe {$group->name}.";

        return response()->json([
            'status' => 'success',
            'message' => $message,
            'group' => [
                'id' => $group->id,
                'name' => $group->name,
                'students_count' => $group->students()->count(),
            ],
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'level' => $student->level,
                'phone' => $student->phone,
            ],
            'enrollment_created' => $enrollmentCreated,
            'enrollment' => $enrollment ? [
                'id' => $enrollment->id,
                'subject_name' => $enrollment->subject_name,
                'subject_id' => $enrollment->subject_id,
                'teacher_id' => $enrollment->teacher_id,
                'group_name' => $enrollment->group_name,
                'sessions_per_month' => (int) $enrollment->sessions_per_month,
                'price_per_session' => (float) $enrollment->price_per_session,
                'price_per_month' => (float) $enrollment->price_per_month,
            ] : null,
        ], 200);
    }

    /**
     * Détacher un élève d'un groupe.
     */
    public function detachStudent(Request $request, $groupId, $studentId): JsonResponse
    {
        $group = $this->resolveGroupModel($groupId);
        $student = Student::findOrFail($studentId);

        $isAttached = $group->students()->where('students.id', $studentId)->exists();

        if (!$isAttached) {
            if ($student->group_name === $group->name) {
                $student->update(['group_name' => null]);
                return response()->json([
                    'message' => "L'élève {$student->name} a été retiré du groupe {$group->name}.",
                ]);
            }

            return response()->json([
                'message' => "L'élève {$student->name} n'appartient pas au groupe {$group->name}.",
            ], 404);
        }

        $group->students()->detach($studentId);

        if ($student->group_name === $group->name) {
            $student->update(['group_name' => null]);
        }

        return response()->json([
            'message' => "L'élève {$student->name} a été retiré du groupe {$group->name}.",
        ]);
    }

    protected function resolveTeacherIdInput($teacherId): ?int
    {
        if (empty($teacherId)) {
            return null;
        }
        $id = (int) $teacherId;
        if (Teacher::where('id', $id)->exists()) {
            return $id;
        }
        $linked = Teacher::where('user_id', $id)->first();

        return $linked ? $linked->id : $id;
    }

    protected function formatGroup(Group $group): array
    {
        $data = $group->toArray();
        $subjectName = $this->enrollmentService->resolveSubjectName($group);
        $teacher = $this->enrollmentService->resolveTeacher($group);

        $data['subject_name'] = $subjectName !== '' ? $subjectName : null;
        $data['teacher_name'] = $teacher?->name;
        $data['default_price_per_session'] = $this->enrollmentService->defaultSessionPrice($group);

        return $data;
    }
}
