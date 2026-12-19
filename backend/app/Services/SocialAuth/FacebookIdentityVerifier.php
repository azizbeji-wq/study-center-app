<?php

namespace App\Services\SocialAuth;

use Illuminate\Support\Facades\Http;
use Throwable;

class FacebookIdentityVerifier implements SocialIdentityVerifier
{
    private const GRAPH_BASE_URL = 'https://graph.facebook.com/v20.0';

    public function verify(string $token): SocialIdentity
    {
        $appId = trim((string) config('services.facebook.app_id', ''));
        $appSecret = trim((string) config('services.facebook.app_secret', ''));

        if ($appId === '' || $appSecret === '') {
            throw new SocialVerificationException('Connexion Facebook non configurée sur le serveur.', 503);
        }

        $token = trim($token);
        if ($token === '') {
            throw new SocialVerificationException('Jeton Facebook manquant.', 401);
        }

        try {
            $debugResponse = Http::timeout(10)->get(self::GRAPH_BASE_URL . '/debug_token', [
                'input_token' => $token,
                'access_token' => "{$appId}|{$appSecret}",
            ]);
        } catch (Throwable) {
            throw new SocialVerificationException('Impossible de vérifier le jeton Facebook.', 503);
        }

        if (! $debugResponse->successful()) {
            throw new SocialVerificationException('Jeton Facebook invalide.', 401);
        }

        $debugData = $debugResponse->json('data');
        if (! is_array($debugData)) {
            throw new SocialVerificationException('Réponse de vérification Facebook invalide.', 401);
        }

        $isValid = (bool) ($debugData['is_valid'] ?? false);
        $tokenAppId = (string) ($debugData['app_id'] ?? '');

        if (! $isValid || ! hash_equals($appId, $tokenAppId)) {
            throw new SocialVerificationException('Jeton Facebook invalide ou émis pour une autre application.', 401);
        }

        $providerUserId = trim((string) ($debugData['user_id'] ?? ''));

        try {
            $meResponse = Http::timeout(10)->get(self::GRAPH_BASE_URL . '/me', [
                'fields' => 'id,name,email',
                'access_token' => $token,
            ]);
        } catch (Throwable) {
            throw new SocialVerificationException('Impossible de récupérer le profil Facebook.', 503);
        }

        if (! $meResponse->successful()) {
            throw new SocialVerificationException('Impossible de récupérer le profil Facebook.', 401);
        }

        $me = $meResponse->json();
        $id = trim((string) ($me['id'] ?? $providerUserId));
        if ($id === '') {
            throw new SocialVerificationException('Identifiant Facebook manquant.', 401);
        }

        $email = isset($me['email']) ? strtolower(trim((string) $me['email'])) : null;
        $name = isset($me['name']) ? trim((string) $me['name']) : null;

        return new SocialIdentity(
            provider: 'facebook',
            providerUserId: $id,
            email: $email !== '' ? $email : null,
            emailVerified: false, // Facebook auto-match by email is strictly forbidden
            name: $name !== '' ? $name : null,
        );
    }
}
