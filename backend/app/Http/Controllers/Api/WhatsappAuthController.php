<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Center;
use App\Models\LoginVerificationCode;
use App\Models\User;
use App\Models\WhatsappAccessRequest;
use App\Support\TunisianPhone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class WhatsappAuthController extends Controller
{
    private const OTP_TTL_SECONDS = 180;
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * POST /api/auth/whatsapp/initiate
     */
    public function initiate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:40',
        ], [
            'phone.required' => 'Le numéro de téléphone est obligatoire.',
        ]);

        $e164 = TunisianPhone::toE164($validated['phone']);
        if (!$e164) {
            return response()->json([
                'message' => 'Veuillez saisir un numéro de téléphone tunisien valide (ex: +216 XX XXX XXX).',
            ], 422);
        }

        $variants = TunisianPhone::searchVariants($e164);
        $user = User::whereIn('phone', $variants)->first();

        if (!$user) {
            $centers = Center::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'city']);

            $pendingExists = WhatsappAccessRequest::withoutGlobalScope('center')
                ->where('phone', $e164)
                ->where('status', 'pending')
                ->exists();

            return response()->json([
                'status' => 'unknown_phone',
                'phone' => $e164,
                'has_pending_request' => $pendingExists,
                'centers' => $centers,
            ]);
        }

        if (isset($user->is_active) && !$user->is_active) {
            return response()->json([
                'message' => 'Ce compte a été désactivé par la direction. Veuillez contacter le Directeur.',
            ], 403);
        }

        if ($user->role !== 'developer' && $user->center_id !== null) {
            $center = $user->center;
            if ($center && !$center->is_active) {
                return response()->json([
                    'message' => 'Centre suspendu. Veuillez contacter le support technique.',
                ], 403);
            }
        }

        // Invalider les anciens challenges WhatsApp actifs de cet utilisateur
        LoginVerificationCode::where('user_id', $user->id)
            ->where('channel', 'whatsapp')
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $code = $this->generateShortCode();
        $challengeToken = bin2hex(random_bytes(32));

        LoginVerificationCode::create([
            'user_id' => $user->id,
            'channel' => 'whatsapp',
            'phone' => $e164,
            'challenge_token' => $challengeToken,
            'code_hash' => Hash::make($code),
            'code_lookup' => $code,
            'attempts' => 0,
            'expires_at' => now()->addSeconds(self::OTP_TTL_SECONDS),
            'ip_address' => $request->ip(),
        ]);

        $businessPhone = preg_replace('/[^\d]/', '', (string) config('services.whatsapp.business_phone', ''));
        $waLink = $businessPhone
            ? "https://wa.me/{$businessPhone}?text=" . rawurlencode($code)
            : 'https://wa.me/?text=' . rawurlencode($code);

        return response()->json([
            'status' => 'pending_verification',
            'code' => $code,
            'wa_link' => $waLink,
            'expires_in' => self::OTP_TTL_SECONDS,
            'challenge_id' => $challengeToken,
        ]);
    }

    /**
     * GET /api/auth/whatsapp/status/{challenge_id}
     */
    public function status(Request $request, string $challengeId): JsonResponse
    {
        $record = LoginVerificationCode::with('user')
            ->where('challenge_token', $challengeId)
            ->where('channel', 'whatsapp')
            ->first();

        if (!$record || $record->consumed_at !== null) {
            return response()->json([
                'status' => 'expired',
                'message' => 'Code expiré ou déjà utilisé.',
            ]);
        }

        if ($record->expires_at->isPast()) {
            $record->update([
                'consumed_at' => now(),
                'code_lookup' => null,
            ]);

            return response()->json([
                'status' => 'expired',
                'message' => 'Le code de vérification a expiré.',
            ]);
        }

        if ($record->verified_at === null) {
            return response()->json([
                'status' => 'pending',
            ]);
        }

        $user = $record->user;
        if (!$user || (isset($user->is_active) && !$user->is_active)) {
            $record->update(['consumed_at' => now(), 'code_lookup' => null]);

            return response()->json([
                'status' => 'expired',
                'message' => 'Ce compte a été désactivé.',
            ], 403);
        }

        if ($user->role !== 'developer' && $user->center_id !== null) {
            $center = $user->center;
            if ($center && !$center->is_active) {
                $record->update(['consumed_at' => now(), 'code_lookup' => null]);

                return response()->json([
                    'message' => 'Centre suspendu. Veuillez contacter le support technique.',
                ], 403);
            }
        }

        // Consommer immédiatement le challenge pour empêcher toute réutilisation
        $record->update([
            'consumed_at' => now(),
            'code_lookup' => null,
        ]);

        ActivityLog::record(
            $user,
            'account',
            'whatsapp_login',
            "Connexion WhatsApp de {$user->name}",
            ['channel' => 'whatsapp'],
            $request->ip()
        );

        $sessionPayload = AuthController::issueSanctumSessionResponse($user)->getData(true);
        $sessionPayload['status'] = 'verified';

        return response()->json($sessionPayload);
    }

    /**
     * POST /api/auth/whatsapp/request-access
     */
    public function requestAccess(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:40',
            'full_name' => 'required|string|max:255',
            'center_id' => 'required|integer|exists:centers,id',
            'requested_role' => 'required|in:teacher,secretary',
        ], [
            'phone.required' => 'Le numéro de téléphone est obligatoire.',
            'full_name.required' => 'Le nom complet est obligatoire.',
            'center_id.required' => 'Veuillez sélectionner un centre.',
            'center_id.exists' => 'Le centre sélectionné est introuvable.',
            'requested_role.required' => 'Veuillez choisir un rôle.',
            'requested_role.in' => 'Le rôle demandé doit être enseignant ou secrétaire.',
        ]);

        $e164 = TunisianPhone::toE164($validated['phone']);
        if (!$e164) {
            return response()->json([
                'message' => 'Numéro de téléphone tunisien invalide.',
            ], 422);
        }

        $center = Center::where('id', $validated['center_id'])
            ->where('is_active', true)
            ->first();

        if (!$center) {
            return response()->json([
                'message' => 'Ce centre est actuellement suspendu ou indisponible.',
            ], 422);
        }

        $existingPending = WhatsappAccessRequest::withoutGlobalScope('center')
            ->where('phone', $e164)
            ->where('center_id', $center->id)
            ->where('status', 'pending')
            ->exists();

        if ($existingPending) {
            return response()->json([
                'message' => 'Une demande d\'accès est déjà en attente pour ce numéro dans ce centre.',
            ], 422);
        }

        $accessRequest = WhatsappAccessRequest::withoutGlobalScope('center')->create([
            'center_id' => $center->id,
            'phone' => $e164,
            'full_name' => trim($validated['full_name']),
            'requested_role' => $validated['requested_role'],
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Demande envoyée avec succès. Elle est en attente de validation par le directeur du centre.',
            'status' => 'pending',
            'request' => $accessRequest,
        ], 201);
    }

    private function generateShortCode(): string
    {
        $alphabet = self::CODE_ALPHABET;
        $max = strlen($alphabet) - 1;
        $suffix = '';

        for ($i = 0; $i < 5; $i++) {
            $suffix .= $alphabet[random_int(0, $max)];
        }

        return 'LOGIN-' . $suffix;
    }
}
