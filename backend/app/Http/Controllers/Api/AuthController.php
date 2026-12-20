<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\LoginVerificationCodeMail;
use App\Models\ActivityLog;
use App\Models\LoginVerificationCode;
use App\Models\User;
use App\Rules\RealEmail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    private const OTP_TTL_MINUTES = 10;
    private const MAX_OTP_ATTEMPTS = 5;
    private const RESEND_COOLDOWN_SECONDS = 30;

    /**
     * Connexion directe par e-mail + mot de passe (sans code OTP par e-mail).
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', new RealEmail()],
            'password' => 'required|string',
        ], [
            'email.required' => 'L\'adresse email est obligatoire.',
            'email.email' => 'Veuillez saisir une adresse email valide.',
            'password.required' => 'Le mot de passe est obligatoire.',
        ]);

        $email = trim($validated['email']);
        $user = User::where('email', $email)->first()
            ?? User::whereRaw('LOWER(email) = ?', [strtolower($email)])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Adresse email ou mot de passe incorrect.',
            ], 401);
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

        $roleLabel = match ($user->role) {
            'director' => 'Directeur',
            'teacher' => 'Enseignant',
            'developer' => 'Support technique',
            default => 'Personnel',
        };

        ActivityLog::record(
            $user,
            'account',
            'login',
            "Connexion de {$user->name} ({$roleLabel})",
            ['email' => self::maskEmail((string) $user->email)],
            $request->ip()
        );

        return self::issueSanctumSessionResponse($user);
    }

    /**
     * Étape 2 : Vérification du code OTP reçu par e-mail et délivrance du jeton Sanctum.
     */
    public function verifyCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'challenge_token' => 'required|string|size:64',
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ], [
            'challenge_token.required' => 'Jeton de vérification manquant.',
            'challenge_token.size' => 'Jeton de vérification invalide.',
            'code.required' => 'Le code de vérification est obligatoire.',
            'code.regex' => 'Le code de vérification doit contenir exactement 6 chiffres.',
        ]);

        $record = LoginVerificationCode::with('user')
            ->where('challenge_token', $validated['challenge_token'])
            ->first();

        if (!$record || $record->consumed_at !== null) {
            return response()->json([
                'message' => 'Session de vérification invalide ou déjà utilisée. Veuillez vous reconnecter.',
            ], 422);
        }

        if ($record->expires_at->isPast()) {
            $record->update(['consumed_at' => now()]);

            return response()->json([
                'message' => 'Le code de vérification a expiré. Veuillez demander un nouveau code.',
            ], 422);
        }

        if ($record->attempts >= self::MAX_OTP_ATTEMPTS) {
            $record->update(['consumed_at' => now()]);

            return response()->json([
                'message' => 'Nombre maximal d\'essais atteint. Veuillez vous reconnecter.',
            ], 429);
        }

        if (!Hash::check($validated['code'], $record->code_hash)) {
            $record->increment('attempts');
            $remaining = max(0, self::MAX_OTP_ATTEMPTS - $record->attempts);

            if ($remaining === 0) {
                $record->update(['consumed_at' => now()]);

                return response()->json([
                    'message' => 'Nombre maximal d\'essais atteint. Veuillez vous reconnecter.',
                ], 429);
            }

            return response()->json([
                'message' => "Code de vérification incorrect. Il vous reste {$remaining} essai(s).",
            ], 422);
        }

        $user = $record->user;
        if (!$user || (isset($user->is_active) && !$user->is_active)) {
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

        $record->update(['consumed_at' => now()]);

        if (!$user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        $roleLabel = match ($user->role) {
            'director' => 'Directeur',
            'teacher' => 'Enseignant',
            'developer' => 'Support technique',
            default => 'Personnel',
        };

        ActivityLog::record(
            $user,
            'account',
            'login',
            "Connexion vérifiée par e-mail de {$user->name} ({$roleLabel})",
            ['email' => self::maskEmail((string) $user->email)],
            $request->ip()
        );

        return self::issueSanctumSessionResponse($user);
    }

    /**
     * Retourne l'utilisateur authentifié et son centre.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $center = $user->center?->toPublicArray();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
                'email' => $user->email,
                'phone' => $user->phone,
                'center_id' => $user->center_id,
                'permissions' => $user->getEffectivePermissions(),
                'teacher_id' => $user->teacher?->id,
                'center' => $center,
            ],
            'center' => $center,
        ]);
    }

    /**
     * Crée un jeton Sanctum avec la durée et le format de réponse communs
     * (réutilisé par verifyCode et par la connexion sociale).
     */
    public static function issueSanctumSessionResponse(User $user): JsonResponse
    {
        $tokenTtlMinutes = $user->role === 'developer'
            ? (int) config('dev.session_timeout_minutes', 30)
            : 120;

        $token = $user->createToken('auth_token', ['*'], now()->addMinutes($tokenTtlMinutes))->plainTextToken;
        $center = $user->center?->toPublicArray();

        return response()->json([
            'status' => 'success',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
                'email' => $user->email,
                'center_id' => $user->center_id,
                'permissions' => $user->getEffectivePermissions(),
                'teacher_id' => $user->teacher?->id,
                'center' => $center,
            ],
            'center' => $center,
            'token' => $token,
            'expires_in' => $tokenTtlMinutes * 60,
            'login_time' => now()->toISOString(),
        ]);
    }

    /**
     * Renvoi d'un nouveau code de vérification pour un challenge actif.
     */
    public function resendCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'challenge_token' => 'required|string|size:64',
        ], [
            'challenge_token.required' => 'Jeton de vérification manquant.',
            'challenge_token.size' => 'Jeton de vérification invalide.',
        ]);

        $record = LoginVerificationCode::with('user')
            ->where('challenge_token', $validated['challenge_token'])
            ->whereNull('consumed_at')
            ->first();

        if (!$record || !$record->user) {
            return response()->json([
                'message' => 'Session de vérification invalide ou expirée. Veuillez vous reconnecter.',
            ], 422);
        }

        $user = $record->user;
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

        if ($record->created_at && $record->created_at->gt(now()->subSeconds(self::RESEND_COOLDOWN_SECONDS))) {
            return response()->json([
                'message' => 'Veuillez patienter quelques secondes avant de demander un nouveau code.',
            ], 429);
        }

        return $this->issueAndSendVerificationCode($user, $request);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnecté avec succès']);
    }

    private function issueAndSendVerificationCode(User $user, Request $request): JsonResponse
    {
        LoginVerificationCode::where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $challengeToken = bin2hex(random_bytes(32));

        $verification = LoginVerificationCode::create([
            'user_id' => $user->id,
            'challenge_token' => $challengeToken,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
            'ip_address' => $request->ip(),
        ]);

        try {
            Mail::to($user->email)->send(
                new LoginVerificationCodeMail($user, $code, self::OTP_TTL_MINUTES)
            );
        } catch (\Throwable $e) {
            $verification->delete();
            Log::error('Échec envoi code de vérification email', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Impossible d\'envoyer le code de vérification par e-mail. Vérifiez la configuration SMTP.',
            ], 503);
        }

        return response()->json([
            'status' => 'verification_required',
            'requires_verification' => true,
            'challenge_token' => $challengeToken,
            'masked_email' => self::maskEmail($user->email),
            'expires_in_seconds' => self::OTP_TTL_MINUTES * 60,
            'message' => 'Un code de vérification à 6 chiffres a été envoyé à votre adresse e-mail.',
        ]);
    }

    public static function maskEmail(string $email): string
    {
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return '***';
        }

        [$local, $domain] = $parts;
        $len = strlen($local);
        if ($len <= 2) {
            return substr($local, 0, 1) . '***@' . $domain;
        }

        return substr($local, 0, 2) . str_repeat('*', min(5, max(2, $len - 3))) . substr($local, -1) . '@' . $domain;
    }
}
