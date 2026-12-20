<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Center;
use App\Models\SocialAccessRequest;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\SocialAuth\SocialIdentityVerifier;
use App\Services\SocialAuth\SocialVerificationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SocialAuthController extends Controller
{
    public const UNAUTHORIZED_ACCOUNT_MESSAGE = 'Aucun compte autorisé pour cette adresse. Contactez la direction du centre.';
    public const FACEBOOK_NOT_LINKED_MESSAGE = 'Ce compte Facebook n\'est pas encore lié. Connectez-vous d\'abord par e-mail, puis reliez-le dans Mon compte.';

    /**
     * GET /api/auth/providers (public, throttle:60,1)
     * Exposes only enabled flags and public client/app IDs — never any secret.
     */
    public function providers(): JsonResponse
    {
        $googleClientId = trim((string) config('services.google.client_id', ''));
        $facebookAppId = trim((string) config('services.facebook.app_id', ''));
        $facebookAppSecret = trim((string) config('services.facebook.app_secret', ''));

        $googleEnabled = $googleClientId !== '';
        $facebookEnabled = $facebookAppId !== '' && $facebookAppSecret !== '';

        return response()->json([
            'google' => [
                'enabled' => $googleEnabled,
                'client_id' => $googleEnabled ? $googleClientId : null,
            ],
            'facebook' => [
                'enabled' => $facebookEnabled,
                'app_id' => $facebookEnabled ? $facebookAppId : null,
            ],
        ]);
    }

    /**
     * POST /api/auth/google (public, throttle:10,1)
     */
    public function google(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'credential' => ['required', 'string'],
        ], [
            'credential.required' => 'Jeton Google manquant.',
        ]);

        try {
            $identity = $this->resolveVerifier('google')->verify($validated['credential']);
        } catch (SocialVerificationException $e) {
            ActivityLog::record(
                'Connexion Google',
                'account',
                'social_login_refused',
                'Connexion Google refusée : jeton invalide.',
                ['provider' => 'google', 'reason' => 'invalid_token'],
                $request->ip()
            );

            return response()->json(['message' => $e->getMessage()], $e->statusCode);
        }

        $maskedEmail = $identity->email ? AuthController::maskEmail($identity->email) : null;

        // 1. Existing social link takes priority
        $link = SocialAccount::with('user')
            ->where('provider', 'google')
            ->where('provider_user_id', $identity->providerUserId)
            ->first();

        $user = $link?->user;

        // 2. Otherwise match by email ONLY if Google confirmed email_verified = true
        if (! $user) {
            if (! $identity->emailVerified || ! $identity->email) {
                ActivityLog::record(
                    'Connexion Google',
                    'account',
                    'social_login_refused',
                    'Connexion Google refusée : adresse e-mail non vérifiée.',
                    ['provider' => 'google', 'email' => $maskedEmail, 'reason' => 'email_not_verified'],
                    $request->ip()
                );

                return response()->json(['message' => self::UNAUTHORIZED_ACCOUNT_MESSAGE], 403);
            }

            $user = User::where('email', $identity->email)->first()
                ?? User::whereRaw('LOWER(email) = ?', [strtolower($identity->email)])->first();

            if (! $user) {
                $signupToken = Str::random(64);
                Cache::put("social_signup:{$signupToken}", [
                    'provider' => 'google',
                    'provider_user_id' => $identity->providerUserId,
                    'name' => $identity->name ?? '',
                    'email' => $identity->email,
                ], now()->addMinutes(10));

                $centers = Center::query()
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get(['id', 'name', 'city']);

                $hasPending = SocialAccessRequest::withoutGlobalScope('center')
                    ->where('provider', 'google')
                    ->where('provider_user_id', $identity->providerUserId)
                    ->where('status', 'pending')
                    ->exists();

                return response()->json([
                    'status' => 'needs_registration',
                    'provider' => 'google',
                    'signup_token' => $signupToken,
                    'has_pending_request' => $hasPending,
                    'profile' => [
                        'name' => $identity->name ?? '',
                        'email' => $identity->email,
                    ],
                    'centers' => $centers,
                ]);
            }
        }

        if ($denied = $this->guardUserAllowedForSocialLogin($user, 'google', $maskedEmail, $request)) {
            return $denied;
        }

        // Create link automatically on first verified email match
        if (! $link) {
            SocialAccount::updateOrCreate(
                ['user_id' => $user->id, 'provider' => 'google'],
                ['provider_user_id' => $identity->providerUserId, 'email' => $identity->email]
            );
        }

        ActivityLog::record(
            $user,
            'account',
            'social_login',
            "Connexion Google réussie ({$user->role})",
            ['provider' => 'google', 'email' => $maskedEmail ?? AuthController::maskEmail((string) $user->email)],
            $request->ip()
        );

        return AuthController::issueSanctumSessionResponse($user);
    }

    /**
     * POST /api/auth/facebook (public, throttle:10,1)
     * NEVER auto-matches by email — requires an existing social_accounts link.
     */
    public function facebook(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'access_token' => ['required', 'string'],
        ], [
            'access_token.required' => 'Jeton Facebook manquant.',
        ]);

        try {
            $identity = $this->resolveVerifier('facebook')->verify($validated['access_token']);
        } catch (SocialVerificationException $e) {
            ActivityLog::record(
                'Connexion Facebook',
                'account',
                'social_login_refused',
                'Connexion Facebook refusée : jeton invalide.',
                ['provider' => 'facebook', 'reason' => 'invalid_token'],
                $request->ip()
            );

            return response()->json(['message' => $e->getMessage()], $e->statusCode);
        }

        $maskedEmail = $identity->email ? AuthController::maskEmail($identity->email) : null;

        $link = SocialAccount::with('user')
            ->where('provider', 'facebook')
            ->where('provider_user_id', $identity->providerUserId)
            ->first();

        $user = $link?->user;

        // If no direct link yet, match an existing user by email if provided
        if (! $user && $identity->email) {
            $user = User::where('email', $identity->email)->first()
                ?? User::whereRaw('LOWER(email) = ?', [strtolower($identity->email)])->first();
        }

        // Unknown Facebook user -> return needs_registration with temporary signup_token (10 min)
        if (! $user) {
            $signupToken = Str::random(64);
            Cache::put("social_signup:{$signupToken}", [
                'provider' => 'facebook',
                'provider_user_id' => $identity->providerUserId,
                'name' => $identity->name ?? '',
                'email' => $identity->email,
            ], now()->addMinutes(10));

            $centers = Center::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'city']);

            $hasPending = SocialAccessRequest::withoutGlobalScope('center')
                ->where('provider', 'facebook')
                ->where('provider_user_id', $identity->providerUserId)
                ->where('status', 'pending')
                ->exists();

            return response()->json([
                'status' => 'needs_registration',
                'provider' => 'facebook',
                'signup_token' => $signupToken,
                'has_pending_request' => $hasPending,
                'profile' => [
                    'name' => $identity->name ?? '',
                    'email' => $identity->email,
                ],
                'centers' => $centers,
            ]);
        }

        if ($denied = $this->guardUserAllowedForSocialLogin($user, 'facebook', $maskedEmail, $request)) {
            return $denied;
        }

        if (! $link) {
            SocialAccount::updateOrCreate(
                ['user_id' => $user->id, 'provider' => 'facebook'],
                ['provider_user_id' => $identity->providerUserId, 'email' => $identity->email]
            );
        }

        ActivityLog::record(
            $user,
            'account',
            'social_login',
            "Connexion Facebook réussie ({$user->role})",
            ['provider' => 'facebook', 'email' => $maskedEmail ?? AuthController::maskEmail((string) $user->email)],
            $request->ip()
        );

        return AuthController::issueSanctumSessionResponse($user);
    }

    /**
     * POST /api/auth/social/request-access (public, throttle:10,1)
     */
    public function requestAccess(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'signup_token' => 'required|string|max:128',
            'center_id' => 'required|integer|exists:centers,id',
            'requested_role' => 'required|in:teacher,secretary',
            'full_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:40',
        ], [
            'signup_token.required' => 'Jeton d\'inscription manquant.',
            'center_id.required' => 'Veuillez sélectionner un centre.',
            'center_id.exists' => 'Le centre sélectionné est introuvable.',
            'requested_role.required' => 'Veuillez choisir un rôle.',
            'requested_role.in' => 'Le rôle demandé doit être enseignant ou secrétaire.',
        ]);

        $cacheKey = "social_signup:{$validated['signup_token']}";
        $payload = Cache::get($cacheKey);

        if (! is_array($payload) || empty($payload['provider_user_id'])) {
            return response()->json([
                'message' => 'La session d\'inscription a expiré. Veuillez cliquer à nouveau sur Continuer avec Facebook.',
            ], 422);
        }

        $center = Center::where('id', $validated['center_id'])
            ->where('is_active', true)
            ->first();

        if (! $center) {
            return response()->json([
                'message' => 'Ce centre est actuellement suspendu ou indisponible.',
            ], 422);
        }

        $existingPending = SocialAccessRequest::withoutGlobalScope('center')
            ->where('provider', $payload['provider'])
            ->where('provider_user_id', $payload['provider_user_id'])
            ->where('center_id', $center->id)
            ->where('status', 'pending')
            ->exists();

        if ($existingPending) {
            return response()->json([
                'message' => 'Une demande d\'accès est déjà en attente pour ce compte dans ce centre.',
            ], 422);
        }

        $fullName = trim((string) ($validated['full_name'] ?? $payload['name'] ?? ''));
        if ($fullName === '') {
            return response()->json([
                'message' => 'Le nom complet est obligatoire.',
            ], 422);
        }

        $accessRequest = SocialAccessRequest::withoutGlobalScope('center')->create([
            'center_id' => $center->id,
            'provider' => $payload['provider'],
            'provider_user_id' => $payload['provider_user_id'],
            'email' => $payload['email'] ?? null,
            'full_name' => $fullName,
            'phone' => $validated['phone'] ?? null,
            'requested_role' => $validated['requested_role'],
            'status' => 'pending',
        ]);

        Cache::forget($cacheKey);

        return response()->json([
            'message' => 'Demande envoyée avec succès. Elle est en attente de validation par le directeur du centre.',
            'status' => 'pending',
            'request' => $accessRequest,
        ], 201);
    }

    /**
     * GET /api/auth/links (auth:sanctum)
     */
    public function links(Request $request): JsonResponse
    {
        $user = $request->user();
        $accounts = $user->socialAccounts()->get()->keyBy('provider');

        $format = function (string $provider) use ($accounts): array {
            $acc = $accounts->get($provider);
            return [
                'provider' => $provider,
                'linked' => $acc !== null,
                'email' => $acc?->email ? AuthController::maskEmail($acc->email) : null,
                'linked_at' => $acc?->created_at?->toISOString(),
            ];
        };

        return response()->json([
            'google' => $format('google'),
            'facebook' => $format('facebook'),
        ]);
    }

    /**
     * POST /api/auth/link/{provider} (auth:sanctum, throttle:10,1)
     */
    public function link(Request $request, string $provider): JsonResponse
    {
        if (! in_array($provider, ['google', 'facebook'], true)) {
            return response()->json(['message' => 'Fournisseur non pris en charge.'], 404);
        }

        $user = $request->user();
        if (strtolower((string) $user->role) === 'developer') {
            return response()->json([
                'message' => 'La connexion sociale est désactivée pour le rôle Support technique.',
            ], 403);
        }

        $tokenField = $provider === 'google' ? 'credential' : 'access_token';
        $validated = $request->validate([
            $tokenField => ['required', 'string'],
        ], [
            "{$tokenField}.required" => 'Jeton de vérification manquant.',
        ]);

        try {
            $identity = $this->resolveVerifier($provider)->verify($validated[$tokenField]);
        } catch (SocialVerificationException $e) {
            return response()->json(['message' => $e->getMessage()], $e->statusCode);
        }

        if ($provider === 'google' && ! $identity->emailVerified) {
            return response()->json([
                'message' => 'Votre adresse Google doit être vérifiée pour pouvoir être liée.',
            ], 403);
        }

        $existingForProviderId = SocialAccount::where('provider', $provider)
            ->where('provider_user_id', $identity->providerUserId)
            ->first();

        if ($existingForProviderId && (int) $existingForProviderId->user_id !== (int) $user->id) {
            return response()->json([
                'message' => 'Ce compte externe est déjà lié à un autre utilisateur.',
            ], 409);
        }

        $account = SocialAccount::updateOrCreate(
            ['user_id' => $user->id, 'provider' => $provider],
            [
                'provider_user_id' => $identity->providerUserId,
                'email' => $identity->email,
            ]
        );

        ActivityLog::record(
            $user,
            'account',
            'social_linked',
            "Liaison du compte {$provider} effectuée.",
            ['provider' => $provider, 'email' => $identity->email ? AuthController::maskEmail($identity->email) : null],
            $request->ip()
        );

        return response()->json([
            'message' => 'Compte ' . ucfirst($provider) . ' lié avec succès.',
            'link' => [
                'provider' => $provider,
                'linked' => true,
                'email' => $account->email ? AuthController::maskEmail($account->email) : null,
                'linked_at' => $account->created_at?->toISOString(),
            ],
        ]);
    }

    /**
     * DELETE /api/auth/link/{provider} (auth:sanctum)
     */
    public function unlink(Request $request, string $provider): JsonResponse
    {
        if (! in_array($provider, ['google', 'facebook'], true)) {
            return response()->json(['message' => 'Fournisseur non pris en charge.'], 404);
        }

        $user = $request->user();
        $deleted = SocialAccount::where('user_id', $user->id)
            ->where('provider', $provider)
            ->delete();

        if ($deleted) {
            ActivityLog::record(
                $user,
                'account',
                'social_unlinked',
                "Suppression de la liaison {$provider}.",
                ['provider' => $provider],
                $request->ip()
            );
        }

        return response()->json([
            'message' => 'Compte ' . ucfirst($provider) . ' délié avec succès.',
        ]);
    }

    private function guardUserAllowedForSocialLogin(User $user, string $provider, ?string $maskedEmail, Request $request): ?JsonResponse
    {
        if (isset($user->is_active) && ! $user->is_active) {
            ActivityLog::record(
                $user,
                'account',
                'social_login_refused',
                "Connexion {$provider} refusée : compte désactivé.",
                ['provider' => $provider, 'email' => $maskedEmail, 'reason' => 'inactive'],
                $request->ip()
            );

            return response()->json([
                'message' => 'Ce compte a été désactivé par la direction. Veuillez contacter le Directeur.',
            ], 403);
        }

        if ($user->role !== 'developer' && $user->center_id !== null) {
            $center = $user->center;
            if ($center && !$center->is_active) {
                ActivityLog::record(
                    $user,
                    'account',
                    'social_login_refused',
                    "Connexion {$provider} refusée : centre suspendu.",
                    ['provider' => $provider, 'email' => $maskedEmail, 'reason' => 'center_suspended'],
                    $request->ip()
                );

                return response()->json([
                    'message' => 'Centre suspendu. Veuillez contacter le support technique.',
                ], 403);
            }
        }

        if (strtolower((string) $user->role) === 'developer') {
            ActivityLog::record(
                $user,
                'account',
                'social_login_refused',
                "Connexion {$provider} refusée : interdite pour le rôle developer.",
                ['provider' => $provider, 'email' => $maskedEmail, 'reason' => 'developer_forbidden'],
                $request->ip()
            );

            return response()->json([
                'message' => 'La connexion sociale est interdite pour ce compte. Utilisez votre mot de passe et le code par e-mail.',
            ], 403);
        }

        return null;
    }

    private function resolveVerifier(string $provider): SocialIdentityVerifier
    {
        return app("social.verifier.{$provider}");
    }
}
