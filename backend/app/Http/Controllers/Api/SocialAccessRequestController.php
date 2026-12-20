<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SocialAccessRequest;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SocialAccessRequestController extends Controller
{
    /**
     * GET /api/social-access-requests
     */
    public function index(Request $request): JsonResponse
    {
        $query = SocialAccessRequest::query()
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
     * POST /api/social-access-requests/{socialAccessRequest}/approve
     */
    public function approve(Request $request, SocialAccessRequest $socialAccessRequest): JsonResponse
    {
        if ($socialAccessRequest->status !== 'pending') {
            return response()->json([
                'message' => 'Cette demande a déjà été traitée.',
            ], 422);
        }

        $validated = $request->validate([
            'requested_role' => 'sometimes|in:teacher,secretary',
        ]);

        $finalRole = $validated['requested_role'] ?? $socialAccessRequest->requested_role;
        $director = $request->user();

        [$user, $updatedRequest] = DB::transaction(function () use ($socialAccessRequest, $finalRole, $director) {
            $existingLink = SocialAccount::where('provider', $socialAccessRequest->provider)
                ->where('provider_user_id', $socialAccessRequest->provider_user_id)
                ->first();

            if ($existingLink && $existingLink->user) {
                $user = $existingLink->user;
            } else {
                $email = $socialAccessRequest->email ? strtolower(trim($socialAccessRequest->email)) : null;
                $user = $email
                    ? User::withoutGlobalScope('center')->whereRaw('LOWER(email) = ?', [$email])->first()
                    : null;

                if (!$user) {
                    if (!$email) {
                        $email = "{$socialAccessRequest->provider}." . Str::lower(Str::random(10)) . '@social.local';
                    }

                    $user = User::create([
                        'center_id' => $socialAccessRequest->center_id,
                        'name' => $socialAccessRequest->full_name,
                        'email' => $email,
                        'phone' => $socialAccessRequest->phone,
                        'role' => $finalRole,
                        'password' => Hash::make(Str::random(32)),
                        'is_active' => true,
                    ]);
                }

                SocialAccount::updateOrCreate(
                    ['user_id' => $user->id, 'provider' => $socialAccessRequest->provider],
                    [
                        'provider_user_id' => $socialAccessRequest->provider_user_id,
                        'email' => $socialAccessRequest->email,
                    ]
                );
            }

            $socialAccessRequest->update([
                'requested_role' => $finalRole,
                'status' => 'approved',
                'reviewed_by' => $director->id,
                'reviewed_at' => now(),
            ]);

            return [$user, $socialAccessRequest->fresh()];
        });

        ActivityLog::record(
            $director,
            'account',
            'social_request_approved',
            "Approbation de la demande {$updatedRequest->provider} de {$updatedRequest->full_name} ({$finalRole})",
            ['request_id' => $updatedRequest->id, 'user_id' => $user->id],
            $request->ip()
        );

        return response()->json([
            'message' => 'Demande approuvée et compte créé avec succès.',
            'request' => $updatedRequest,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'center_id' => $user->center_id,
            ],
        ]);
    }

    /**
     * POST /api/social-access-requests/{socialAccessRequest}/reject
     */
    public function reject(Request $request, SocialAccessRequest $socialAccessRequest): JsonResponse
    {
        if ($socialAccessRequest->status !== 'pending') {
            return response()->json([
                'message' => 'Cette demande a déjà été traitée.',
            ], 422);
        }

        $director = $request->user();

        $socialAccessRequest->update([
            'status' => 'rejected',
            'reviewed_by' => $director->id,
            'reviewed_at' => now(),
        ]);

        ActivityLog::record(
            $director,
            'account',
            'social_request_rejected',
            "Refus de la demande {$socialAccessRequest->provider} de {$socialAccessRequest->full_name}",
            ['request_id' => $socialAccessRequest->id],
            $request->ip()
        );

        return response()->json([
            'message' => 'Demande refusée.',
            'request' => $socialAccessRequest->fresh(),
        ]);
    }
}
