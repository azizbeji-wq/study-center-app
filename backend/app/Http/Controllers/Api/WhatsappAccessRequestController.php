<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\WhatsappAccessRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class WhatsappAccessRequestController extends Controller
{
    /**
     * GET /api/whatsapp-access-requests
     * Liste les demandes d'accès du centre du directeur connecté.
     */
    public function index(Request $request): JsonResponse
    {
        $query = WhatsappAccessRequest::query()
            ->with('reviewer:id,name')
            ->orderByDesc('created_at');

        if ($status = $request->query('status')) {
            if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
                $query->where('status', $status);
            }
        }

        return response()->json([
            'data' => $query->get(),
        ]);
    }

    /**
     * POST /api/whatsapp-access-requests/{whatsappAccessRequest}/approve
     * Transaction atomique : crée le User et approuve la demande.
     */
    public function approve(Request $request, WhatsappAccessRequest $whatsappAccessRequest): JsonResponse
    {
        if ($whatsappAccessRequest->status !== 'pending') {
            return response()->json([
                'message' => 'Cette demande a déjà été traitée.',
            ], 422);
        }

        $validated = $request->validate([
            'requested_role' => 'sometimes|in:teacher,secretary',
        ]);

        $finalRole = $validated['requested_role'] ?? $whatsappAccessRequest->requested_role;
        $director = $request->user();

        [$user, $updatedRequest] = DB::transaction(function () use ($whatsappAccessRequest, $finalRole, $director) {
            $existingUser = User::withoutGlobalScope('center')
                ->where('phone', $whatsappAccessRequest->phone)
                ->first();

            if ($existingUser) {
                $user = $existingUser;
            } else {
                $digits = preg_replace('/[^\d]/', '', $whatsappAccessRequest->phone);
                $email = "wa.{$digits}.{$whatsappAccessRequest->center_id}@whatsapp.local";
                while (User::withoutGlobalScope('center')->where('email', $email)->exists()) {
                    $email = 'wa.' . Str::lower(Str::random(8)) . '@whatsapp.local';
                }

                $user = User::create([
                    'center_id' => $whatsappAccessRequest->center_id,
                    'name' => $whatsappAccessRequest->full_name,
                    'email' => $email,
                    'phone' => $whatsappAccessRequest->phone,
                    'role' => $finalRole,
                    'password' => Hash::make(Str::random(32)),
                    'is_active' => true,
                ]);
            }

            $whatsappAccessRequest->update([
                'requested_role' => $finalRole,
                'status' => 'approved',
                'reviewed_by' => $director->id,
                'reviewed_at' => now(),
            ]);

            return [$user, $whatsappAccessRequest->fresh()];
        });

        ActivityLog::record(
            $director,
            'account',
            'whatsapp_request_approved',
            "Approbation de la demande WhatsApp de {$updatedRequest->full_name} ({$finalRole})",
            ['request_id' => $updatedRequest->id, 'user_id' => $user->id],
            $request->ip()
        );

        return response()->json([
            'message' => 'Demande approuvée et compte créé avec succès.',
            'request' => $updatedRequest,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'role' => $user->role,
                'center_id' => $user->center_id,
            ],
        ]);
    }

    /**
     * POST /api/whatsapp-access-requests/{whatsappAccessRequest}/reject
     */
    public function reject(Request $request, WhatsappAccessRequest $whatsappAccessRequest): JsonResponse
    {
        if ($whatsappAccessRequest->status !== 'pending') {
            return response()->json([
                'message' => 'Cette demande a déjà été traitée.',
            ], 422);
        }

        $director = $request->user();

        $whatsappAccessRequest->update([
            'status' => 'rejected',
            'reviewed_by' => $director->id,
            'reviewed_at' => now(),
        ]);

        ActivityLog::record(
            $director,
            'account',
            'whatsapp_request_rejected',
            "Refus de la demande WhatsApp de {$whatsappAccessRequest->full_name}",
            ['request_id' => $whatsappAccessRequest->id],
            $request->ip()
        );

        return response()->json([
            'message' => 'Demande refusée.',
            'request' => $whatsappAccessRequest->fresh(),
        ]);
    }
}
