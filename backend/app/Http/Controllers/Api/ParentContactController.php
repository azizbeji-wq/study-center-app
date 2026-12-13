<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Teacher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParentContactController extends Controller
{
    /**
     * Extrait uniquement le prénom d'un nom complet.
     */
    private function extractFirstName(?string $fullName): string
    {
        $trimmed = trim((string) $fullName);
        if ($trimmed === '') {
            return 'votre enfant';
        }

        $parts = preg_split('/\s+/u', $trimmed);
        return $parts[0] ?? $trimmed;
    }

    /**
     * GET /api/teacher/last-session-absences
     * Renvoie uniquement les élèves absents ou en retard lors de la dernière séance
     * de l'enseignant connecté (teachers.user_id = utilisateur connecté).
     * Aucune donnée de paiement ni nom complet n'est jamais exposé.
     */
    public function lastSessionAbsences(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user || strtolower((string) $user->role) !== 'teacher') {
            return response()->json([
                'message' => 'Accès réservé aux enseignants.',
            ], 403);
        }

        $teacher = Teacher::where('user_id', $user->id)->first();
        if (! $teacher) {
            return response()->json([
                'session_date' => null,
                'absences' => [],
            ]);
        }

        // Dernière date de séance pointée par cet enseignant
        $latestDate = Attendance::where('teacher_id', $teacher->id)
            ->max('session_date');

        if (! $latestDate) {
            return response()->json([
                'session_date' => null,
                'absences' => [],
            ]);
        }

        // Restriction stricte : uniquement les champs nécessaires (jamais de données de paiement)
        $records = Attendance::with(['student:id,name,parent_phone'])
            ->where('teacher_id', $teacher->id)
            ->whereDate('session_date', $latestDate)
            ->whereIn('status', ['absent', 'late'])
            ->orderBy('group_name')
            ->orderBy('id')
            ->get()
            ->map(function (Attendance $att) {
                return [
                    'student_id' => $att->student_id,
                    'first_name' => $this->extractFirstName($att->student?->name),
                    'group_name' => $att->group_name,
                    'subject_name' => $att->subject_name,
                    'session_date' => (string) $att->session_date,
                    'status' => $att->status,
                    'parent_phone' => $att->student?->parent_phone,
                ];
            })
            ->values();

        return response()->json([
            'session_date' => (string) $latestDate,
            'absences' => $records,
        ]);
    }
}
