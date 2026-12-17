<?php

namespace App\Services;

use App\Models\Group;
use App\Models\Pricing;
use App\Models\Student;
use App\Models\StudentSubjectEnrollment;
use App\Models\Subject;
use App\Models\Teacher;

class GroupEnrollmentService
{
    /**
     * Résout le modèle Subject correspondant à un groupe (via subject_id ou nom/slug).
     */
    public function resolveSubjectModel(Group $group): ?Subject
    {
        if ($group->subject_id) {
            $subject = $group->relationLoaded('subject')
                ? $group->getRelation('subject')
                : Subject::find($group->subject_id);
            if ($subject instanceof Subject) {
                return $subject;
            }
        }

        $rawSubject = $this->rawSubjectAttribute($group);
        if ($rawSubject === '') {
            return null;
        }

        $slug = Subject::normalizeSlug($rawSubject);

        return Subject::where('name', $rawSubject)
            ->orWhere('slug', $slug)
            ->first();
    }

    /**
     * Retourne le nom lisible de la matière du groupe.
     */
    public function resolveSubjectName(Group $group, ?Subject $subjectModel = null): string
    {
        $subjectModel = $subjectModel ?? $this->resolveSubjectModel($group);
        if ($subjectModel) {
            return $subjectModel->name;
        }

        return $this->rawSubjectAttribute($group);
    }

    /**
     * Résout l'enseignant responsable du groupe (teachers.id, ou fallback user_id).
     */
    public function resolveTeacher(Group $group): ?Teacher
    {
        if (!$group->teacher_id) {
            return null;
        }

        if ($group->relationLoaded('teacher')) {
            $loaded = $group->getRelation('teacher');
            if ($loaded instanceof Teacher) {
                return $loaded;
            }
        }

        $teacher = Teacher::find($group->teacher_id);
        if ($teacher) {
            return $teacher;
        }

        return Teacher::where('user_id', $group->teacher_id)->first();
    }

    /**
     * Tarif par séance par défaut applicable à la matière du groupe.
     */
    public function defaultSessionPrice(Group $group): float
    {
        $subjectModel = $this->resolveSubjectModel($group);

        return Pricing::subjectDefaultSessionPrice($subjectModel);
    }

    /**
     * Crée automatiquement l'inscription (StudentSubjectEnrollment) d'un élève
     * à partir de la matière, de l'enseignant et du tarif par défaut de la matière du groupe.
     *
     * Idempotent : n'écrase pas une inscription existante pour (student_id, teacher_id, subject_name).
     *
     * @return array{enrollment: ?StudentSubjectEnrollment, created: bool}
     */
    public function ensureEnrollment(Group $group, Student $student): array
    {
        $subjectModel = $this->resolveSubjectModel($group);
        $subjectName = $this->resolveSubjectName($group, $subjectModel);
        $teacher = $this->resolveTeacher($group);

        if (!$teacher || $subjectName === '') {
            return [
                'enrollment' => null,
                'created' => false,
            ];
        }

        $existing = StudentSubjectEnrollment::where('student_id', $student->id)
            ->where('teacher_id', $teacher->id)
            ->where('subject_name', $subjectName)
            ->first();

        if ($existing) {
            $dirty = false;
            if (empty($existing->group_name)) {
                $existing->group_name = $group->name;
                $dirty = true;
            }
            if (!$existing->subject_id && $subjectModel) {
                $existing->subject_id = $subjectModel->id;
                $dirty = true;
            }
            if ($dirty) {
                $existing->save();
            }

            return [
                'enrollment' => $existing,
                'created' => false,
            ];
        }

        $pricePerSession = Pricing::subjectDefaultSessionPrice($subjectModel);
        $sessionsPerMonth = Pricing::SESSIONS_PER_MONTH;
        $pricePerMonth = round($pricePerSession * $sessionsPerMonth, 2);

        $enrollment = StudentSubjectEnrollment::create([
            'student_id' => $student->id,
            'subject_name' => $subjectName,
            'subject_id' => $subjectModel?->id,
            'teacher_id' => $teacher->id,
            'group_name' => $group->name,
            'sessions_per_month' => $sessionsPerMonth,
            'price_per_session' => $pricePerSession,
            'price_per_month' => $pricePerMonth,
        ]);

        return [
            'enrollment' => $enrollment,
            'created' => true,
        ];
    }

    private function rawSubjectAttribute(Group $group): string
    {
        $attributes = $group->getAttributes();

        return trim((string) ($attributes['subject'] ?? ''));
    }
}
