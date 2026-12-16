<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\SessionNote;
use App\Models\Teacher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionNoteController extends Controller
{
    private function isStaffReader(?string $role): bool
    {
        return in_array(strtolower((string) $role), ['director', 'directeur', 'admin', 'secretary', 'secretaire'], true);
    }

    private function resolveLinkedTeacher($user): ?Teacher
    {
        if (! $user) {
            return null;
        }

        return Teacher::where('user_id', $user->id)->first();
    }

    private function containsHtml(?string $value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        return strip_tags($value) !== $value;
    }

    /**
     * GET /api/session-notes?group_id=&date=
     * Lecture autorisée : directeur, secrétaire, ou enseignant propriétaire du groupe.
     */
    public function show(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'group_id' => 'required|integer|exists:groups,id',
            'date' => 'required|date_format:Y-m-d',
        ], [
            'group_id.required' => 'Le groupe est obligatoire.',
            'group_id.exists' => 'Le groupe demandé est introuvable.',
            'date.required' => 'La date de la séance est obligatoire.',
            'date.date_format' => 'La date doit être au format AAAA-MM-JJ.',
        ]);

        $user = $request->user();
        $group = Group::findOrFail((int) $validated['group_id']);

        if ($this->isStaffReader($user->role)) {
            $note = SessionNote::where('group_id', $group->id)
                ->whereDate('session_date', $validated['date'])
                ->latest('updated_at')
                ->first();
        } else {
            $teacher = $this->resolveLinkedTeacher($user);
            if (! $teacher || (int) $group->teacher_id !== (int) $teacher->id) {
                return response()->json([
                    'message' => 'Accès refusé : ce groupe ne vous est pas assigné.',
                ], 403);
            }

            $note = SessionNote::where('group_id', $group->id)
                ->where('teacher_id', $teacher->id)
                ->whereDate('session_date', $validated['date'])
                ->first();
        }

        return response()->json([
            'note' => $note ? [
                'id' => $note->id,
                'teacher_id' => $note->teacher_id,
                'group_id' => $note->group_id,
                'session_date' => $note->session_date->format('Y-m-d'),
                'summary' => $note->summary,
                'homework' => $note->homework,
                'updated_at' => $note->updated_at?->toISOString(),
            ] : null,
        ]);
    }

    /**
     * PUT /api/session-notes
     * Création ou mise à jour autorisée : uniquement l'enseignant du groupe.
     */
    public function upsert(Request $request): JsonResponse
    {
        $user = $request->user();

        if (strtolower((string) $user->role) !== 'teacher') {
            return response()->json([
                'message' => "Seul l'enseignant responsable du groupe peut enregistrer le compte rendu.",
            ], 403);
        }

        $validated = $request->validate([
            'group_id' => 'required|integer|exists:groups,id',
            'session_date' => 'required|date_format:Y-m-d',
            'summary' => 'required|string|max:1000',
            'homework' => 'nullable|string|max:500',
        ], [
            'group_id.required' => 'Le groupe est obligatoire.',
            'group_id.exists' => 'Le groupe demandé est introuvable.',
            'session_date.required' => 'La date de la séance est obligatoire.',
            'session_date.date_format' => 'La date doit être au format AAAA-MM-JJ.',
            'summary.required' => 'Le résumé de la séance est obligatoire.',
            'summary.max' => 'Le résumé ne doit pas dépasser 1000 caractères.',
            'homework.max' => 'Les devoirs ne doivent pas dépasser 500 caractères.',
        ]);

        $summary = trim($validated['summary']);
        $homework = isset($validated['homework']) ? trim($validated['homework']) : null;
        if ($homework === '') {
            $homework = null;
        }

        if ($summary === '') {
            return response()->json([
                'message' => 'Le résumé de la séance est obligatoire.',
                'errors' => ['summary' => ['Le résumé de la séance est obligatoire.']],
            ], 422);
        }

        if ($this->containsHtml($summary) || $this->containsHtml($homework)) {
            return response()->json([
                'message' => 'Les balises HTML ne sont pas autorisées dans le compte rendu.',
                'errors' => [
                    'summary' => $this->containsHtml($summary) ? ['Aucune balise HTML acceptée.'] : [],
                    'homework' => $this->containsHtml($homework) ? ['Aucune balise HTML acceptée.'] : [],
                ],
            ], 422);
        }

        $teacher = $this->resolveLinkedTeacher($user);
        $group = Group::findOrFail((int) $validated['group_id']);

        if (! $teacher || (int) $group->teacher_id !== (int) $teacher->id) {
            return response()->json([
                'message' => 'Accès refusé : ce groupe ne vous est pas assigné.',
            ], 403);
        }

        $note = SessionNote::updateOrCreate(
            [
                'group_id' => $group->id,
                'session_date' => $validated['session_date'],
                'teacher_id' => $teacher->id,
            ],
            [
                'summary' => $summary,
                'homework' => $homework,
            ]
        );

        return response()->json([
            'message' => 'Compte rendu de séance enregistré.',
            'note' => [
                'id' => $note->id,
                'teacher_id' => $note->teacher_id,
                'group_id' => $note->group_id,
                'session_date' => $note->session_date->format('Y-m-d'),
                'summary' => $note->summary,
                'homework' => $note->homework,
                'updated_at' => $note->updated_at?->toISOString(),
            ],
        ]);
    }
}
