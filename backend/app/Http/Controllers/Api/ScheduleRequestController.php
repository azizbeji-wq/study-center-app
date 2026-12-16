<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Group;
use App\Models\ScheduleRequest;
use App\Models\Teacher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleRequestController extends Controller
{
    private function isStaff(?string $role): bool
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

    private function formatRequest(ScheduleRequest $item): array
    {
        return [
            'id' => $item->id,
            'teacher_id' => $item->teacher_id,
            'teacher_name' => $item->teacher?->name,
            'group_id' => $item->group_id,
            'group_name' => $item->group?->name,
            'session_date' => $item->session_date?->format('Y-m-d'),
            'type' => $item->type,
            'reason' => $item->reason,
            'status' => $item->status,
            'decided_by' => $item->decided_by,
            'decided_by_name' => $item->decider?->name,
            'decided_at' => $item->decided_at?->toISOString(),
            'created_at' => $item->created_at?->toISOString(),
        ];
    }

    /**
     * GET /api/schedule-requests
     * Enseignant : uniquement ses propres demandes.
     * Directeur / Secrétaire : toutes les demandes.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = ScheduleRequest::with(['teacher:id,name', 'group:id,name', 'decider:id,name'])
            ->orderByDesc('created_at');

        if (! $this->isStaff($user->role)) {
            $teacher = $this->resolveLinkedTeacher($user);
            if (! $teacher) {
                return response()->json(['requests' => []]);
            }
            $query->where('teacher_id', $teacher->id);
        }

        $items = $query->get()->map(fn (ScheduleRequest $item) => $this->formatRequest($item))->values();

        return response()->json(['requests' => $items]);
    }

    /**
     * POST /api/schedule-requests
     * Enseignant uniquement, et uniquement pour ses propres groupes.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if (strtolower((string) $user->role) !== 'teacher') {
            return response()->json([
                'message' => 'Seul un enseignant peut signaler un empêchement.',
            ], 403);
        }

        $validated = $request->validate([
            'group_id' => 'required|integer|exists:groups,id',
            'session_date' => 'required|date_format:Y-m-d',
            'type' => 'required|string|in:annulation,report,remplacement',
            'reason' => 'required|string|max:300',
        ], [
            'group_id.required' => 'Le groupe est obligatoire.',
            'group_id.exists' => 'Le groupe demandé est introuvable.',
            'session_date.required' => 'La date de la séance est obligatoire.',
            'session_date.date_format' => 'La date doit être au format AAAA-MM-JJ.',
            'type.required' => 'Le type de demande est obligatoire.',
            'type.in' => 'Type invalide (annulation, report ou remplacement).',
            'reason.required' => 'Le motif est obligatoire.',
            'reason.max' => 'Le motif ne doit pas dépasser 300 caractères.',
        ]);

        $reason = trim($validated['reason']);
        if ($reason === '' || strip_tags($reason) !== $reason) {
            return response()->json([
                'message' => 'Le motif ne peut pas être vide ni contenir de balises HTML.',
                'errors' => ['reason' => ['Motif invalide ou balises HTML détectées.']],
            ], 422);
        }

        $teacher = $this->resolveLinkedTeacher($user);
        $group = Group::findOrFail((int) $validated['group_id']);

        if (! $teacher || (int) $group->teacher_id !== (int) $teacher->id) {
            return response()->json([
                'message' => 'Accès refusé : ce groupe ne vous est pas assigné.',
            ], 403);
        }

        $scheduleRequest = ScheduleRequest::create([
            'teacher_id' => $teacher->id,
            'group_id' => $group->id,
            'session_date' => $validated['session_date'],
            'type' => $validated['type'],
            'reason' => $reason,
            'status' => 'en_attente',
            'decided_by' => null,
            'decided_at' => null,
        ]);

        $scheduleRequest->load(['teacher:id,name', 'group:id,name', 'decider:id,name']);

        ActivityLog::record(
            $user,
            'schedule',
            'schedule_request_created',
            "Demande d'empêchement ({$scheduleRequest->type}) de {$teacher->name} pour {$group->name} le {$validated['session_date']}",
            [
                'schedule_request_id' => $scheduleRequest->id,
                'group_id' => $group->id,
                'type' => $scheduleRequest->type,
                'session_date' => $validated['session_date'],
            ],
            $request->ip()
        );

        return response()->json([
            'message' => 'Demande envoyée.',
            'request' => $this->formatRequest($scheduleRequest),
        ], 201);
    }

    /**
     * PATCH /api/schedule-requests/{id}
     * Directeur et secrétaire uniquement : accepter ou refuser une demande en attente.
     */
    public function decide(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        if (! $this->isStaff($user->role)) {
            return response()->json([
                'message' => 'Accès refusé : seuls le directeur et la secrétaire peuvent traiter cette demande.',
            ], 403);
        }

        $validated = $request->validate([
            'status' => 'required|string|in:acceptée,refusée',
        ], [
            'status.required' => 'La décision est obligatoire.',
            'status.in' => 'Décision invalide (acceptée ou refusée).',
        ]);

        $scheduleRequest = ScheduleRequest::with(['teacher:id,name', 'group:id,name'])->findOrFail($id);

        if ($scheduleRequest->status !== 'en_attente') {
            return response()->json([
                'message' => 'Cette demande a déjà été traitée et ne peut plus être modifiée.',
            ], 409);
        }

        $scheduleRequest->update([
            'status' => $validated['status'],
            'decided_by' => $user->id,
            'decided_at' => now(),
        ]);

        $scheduleRequest->load('decider:id,name');

        ActivityLog::record(
            $user,
            'schedule',
            'schedule_request_decided',
            "Demande d'empêchement #{$scheduleRequest->id} ({$scheduleRequest->teacher?->name} - {$scheduleRequest->group?->name}) {$validated['status']}",
            [
                'schedule_request_id' => $scheduleRequest->id,
                'status' => $validated['status'],
                'decided_by' => $user->id,
            ],
            $request->ip()
        );

        return response()->json([
            'message' => $validated['status'] === 'acceptée' ? 'Demande acceptée.' : 'Demande refusée.',
            'request' => $this->formatRequest($scheduleRequest),
        ]);
    }
}
