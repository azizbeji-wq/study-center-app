<?php

namespace App\Services\SocialAuth;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class GoogleIdentityVerifier implements SocialIdentityVerifier
{
    private const JWKS_URL = 'https://www.googleapis.com/oauth2/v3/certs';
    private const VALID_ISSUERS = ['accounts.google.com', 'https://accounts.google.com'];

    public function verify(string $token): SocialIdentity
    {
        $clientId = trim((string) config('services.google.client_id', ''));
        if ($clientId === '') {
            throw new SocialVerificationException('Connexion Google non configurée sur le serveur.', 503);
        }

        $token = trim($token);
        if ($token === '') {
            throw new SocialVerificationException('Jeton Google manquant.', 401);
        }

        try {
            $jwks = $this->getGoogleJwks();
            $keys = JWK::parseKeySet($jwks, 'RS256');
            $claims = JWT::decode($token, $keys);
        } catch (SocialVerificationException $e) {
            throw $e;
        } catch (Throwable) {
            throw new SocialVerificationException('Jeton Google invalide ou expiré.', 401);
        }

        $issuer = (string) ($claims->iss ?? '');
        if (! in_array($issuer, self::VALID_ISSUERS, true)) {
            throw new SocialVerificationException('Émetteur Google invalide.', 401);
        }

        $audience = $claims->aud ?? '';
        if (! is_string($audience) || ! hash_equals($clientId, $audience)) {
            throw new SocialVerificationException('Audience Google invalide.', 401);
        }

        $exp = (int) ($claims->exp ?? 0);
        if ($exp <= time()) {
            throw new SocialVerificationException('Jeton Google expiré.', 401);
        }

        $sub = trim((string) ($claims->sub ?? ''));
        if ($sub === '') {
            throw new SocialVerificationException('Identifiant Google manquant.', 401);
        }

        $email = isset($claims->email) ? strtolower(trim((string) $claims->email)) : null;
        $emailVerified = filter_var($claims->email_verified ?? false, FILTER_VALIDATE_BOOLEAN);
        $name = isset($claims->name) ? trim((string) $claims->name) : null;

        return new SocialIdentity(
            provider: 'google',
            providerUserId: $sub,
            email: $email !== '' ? $email : null,
            emailVerified: $emailVerified,
            name: $name !== '' ? $name : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function getGoogleJwks(): array
    {
        return Cache::remember('google_oauth_jwks_v3', 3600, function () {
            $response = Http::timeout(10)->get(self::JWKS_URL);
            if (! $response->successful()) {
                throw new SocialVerificationException('Impossible de récupérer les clés publiques Google.', 503);
            }

            $data = $response->json();
            if (! is_array($data) || empty($data['keys'])) {
                throw new SocialVerificationException('Clés publiques Google invalides.', 503);
            }

            return $data;
        });
    }
}
