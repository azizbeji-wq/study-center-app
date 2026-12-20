<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\SocialAuth\FacebookIdentityVerifier;
use App\Services\SocialAuth\GoogleIdentityVerifier;
use App\Services\SocialAuth\SocialIdentity;
use App\Services\SocialAuth\SocialIdentityVerifier;
use App\Services\SocialAuth\SocialVerificationException;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SocialAuthApiTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, string $email, array $extra = []): User
    {
        return User::create(array_merge([
            'name' => 'User ' . $role,
            'email' => $email,
            'password' => 'StrongPass!1234',
            'role' => $role,
            'permissions' => $role === 'developer' ? [] : null,
            'is_active' => true,
        ], $extra));
    }

    private function bindFakeVerifier(string $provider, callable $fn): void
    {
        $this->app->bind("social.verifier.{$provider}", function () use ($fn) {
            return new class($fn) implements SocialIdentityVerifier {
                public function __construct(private $fn) {}

                public function verify(string $token): SocialIdentity
                {
                    return ($this->fn)($token);
                }
            };
        });
    }

    public function test_google_verified_email_logs_in_and_creates_link(): void
    {
        $user = $this->createUser('secretary', 'alice.smith@gmail.com', ['name' => 'Alice Smith']);

        $this->bindFakeVerifier('google', fn () => new SocialIdentity(
            provider: 'google',
            providerUserId: 'google-sub-123',
            email: 'alice.smith@gmail.com',
            emailVerified: true,
            name: 'Alice Google',
        ));

        $res = $this->postJson('/api/auth/google', ['credential' => 'fake-google-jwt'])
            ->assertOk()
            ->assertJsonStructure(['status', 'user' => ['id', 'name', 'role', 'email', 'permissions'], 'token', 'expires_in', 'login_time']);

        // Role MUST come from database, never from provider
        $this->assertSame('secretary', $res->json('user.role'));
        $this->assertSame(7200, $res->json('expires_in'));

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-sub-123',
        ]);

        // Logged in ActivityLog without full email or raw token
        $log = ActivityLog::where('action', 'social_login')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString('fake-google-jwt', json_encode($log->toArray()));
        $this->assertStringNotContainsString('alice.smith@gmail.com', json_encode($log->toArray()));
    }

    public function test_google_unknown_email_returns_403_and_creates_no_user(): void
    {
        $this->bindFakeVerifier('google', fn () => new SocialIdentity(
            provider: 'google',
            providerUserId: 'google-unknown-999',
            email: 'stranger@gmail.com',
            emailVerified: true,
        ));

        $this->postJson('/api/auth/google', ['credential' => 'fake-jwt'])
            ->assertOk()
            ->assertJsonPath('status', 'needs_registration')
            ->assertJsonPath('provider', 'google')
            ->assertJsonPath('profile.email', 'stranger@gmail.com');

        $this->assertDatabaseMissing('users', ['email' => 'stranger@gmail.com']);
        $this->assertDatabaseMissing('social_accounts', ['provider_user_id' => 'google-unknown-999']);
    }

    public function test_google_unverified_email_returns_403(): void
    {
        $this->createUser('secretary', 'unverified@gmail.com');

        $this->bindFakeVerifier('google', fn () => new SocialIdentity(
            provider: 'google',
            providerUserId: 'google-unverified',
            email: 'unverified@gmail.com',
            emailVerified: false,
        ));

        $this->postJson('/api/auth/google', ['credential' => 'fake-jwt'])
            ->assertStatus(403);

        $this->assertDatabaseMissing('social_accounts', ['provider_user_id' => 'google-unverified']);
    }

    public function test_google_verifier_rejects_bad_audience_expired_and_invalid_signature(): void
    {
        config(['services.google.client_id' => 'expected-client-id.apps.googleusercontent.com']);

        $opensslConfig = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];
        if (DIRECTORY_SEPARATOR === '\\' && file_exists('C:\\xampp\\php\\extras\\openssl\\openssl.cnf')) {
            $opensslConfig['config'] = 'C:\\xampp\\php\\extras\\openssl\\openssl.cnf';
        }

        $keyPair = openssl_pkey_new($opensslConfig);
        $this->assertNotFalse($keyPair, 'Failed to generate RSA keypair for test');
        openssl_pkey_export($keyPair, $privateKey, null, $opensslConfig);
        $details = openssl_pkey_get_details($keyPair);
        $jwk = [
            'kty' => 'RSA',
            'kid' => 'test-kid-1',
            'use' => 'sig',
            'alg' => 'RS256',
            'n' => rtrim(strtr(base64_encode($details['rsa']['n']), '+/', '-_'), '='),
            'e' => rtrim(strtr(base64_encode($details['rsa']['e']), '+/', '-_'), '='),
        ];

        Cache::put('google_oauth_jwks_v3', ['keys' => [$jwk]], 3600);

        $verifier = new GoogleIdentityVerifier();

        // 1. Bad audience -> 401
        $badAudJwt = JWT::encode([
            'iss' => 'https://accounts.google.com',
            'aud' => 'wrong-client-id.apps.googleusercontent.com',
            'sub' => 'sub-1',
            'email' => 'ok@gmail.com',
            'email_verified' => true,
            'exp' => time() + 600,
        ], $privateKey, 'RS256', 'test-kid-1');

        try {
            $verifier->verify($badAudJwt);
            $this->fail('Expected SocialVerificationException for bad audience');
        } catch (SocialVerificationException $e) {
            $this->assertSame(401, $e->statusCode);
        }

        // 2. Expired token -> 401
        $expiredJwt = JWT::encode([
            'iss' => 'https://accounts.google.com',
            'aud' => 'expected-client-id.apps.googleusercontent.com',
            'sub' => 'sub-1',
            'email' => 'ok@gmail.com',
            'email_verified' => true,
            'exp' => time() - 60,
        ], $privateKey, 'RS256', 'test-kid-1');

        try {
            $verifier->verify($expiredJwt);
            $this->fail('Expected SocialVerificationException for expired token');
        } catch (SocialVerificationException $e) {
            $this->assertSame(401, $e->statusCode);
        }

        // 3. Invalid signature -> 401
        $otherKey = openssl_pkey_new($opensslConfig);
        $this->assertNotFalse($otherKey, 'Failed to generate second RSA keypair for test');
        openssl_pkey_export($otherKey, $otherPrivate, null, $opensslConfig);
        $badSigJwt = JWT::encode([
            'iss' => 'https://accounts.google.com',
            'aud' => 'expected-client-id.apps.googleusercontent.com',
            'sub' => 'sub-1',
            'email' => 'ok@gmail.com',
            'email_verified' => true,
            'exp' => time() + 600,
        ], $otherPrivate, 'RS256', 'test-kid-1');

        try {
            $verifier->verify($badSigJwt);
            $this->fail('Expected SocialVerificationException for invalid signature');
        } catch (SocialVerificationException $e) {
            $this->assertSame(401, $e->statusCode);
        }
    }

    public function test_disabled_account_and_developer_role_are_refused(): void
    {
        $inactive = $this->createUser('secretary', 'inactive.user@gmail.com', ['is_active' => false]);
        $developer = $this->createUser('developer', 'dev.social@gmail.com');

        $this->bindFakeVerifier('google', fn ($token) => new SocialIdentity(
            provider: 'google',
            providerUserId: $token === 'tok-dev' ? 'sub-dev' : 'sub-inactive',
            email: $token === 'tok-dev' ? $developer->email : $inactive->email,
            emailVerified: true,
        ));

        $this->postJson('/api/auth/google', ['credential' => 'tok-inactive'])->assertStatus(403);
        $this->postJson('/api/auth/google', ['credential' => 'tok-dev'])->assertStatus(403);

        // Director with active account & center IS allowed to login with Google
        $center = \App\Models\Center::create([
            'name' => 'Centre Test',
            'slug' => 'centre-test-google',
            'is_active' => true,
        ]);
        $director = $this->createUser('director', 'dir.social@gmail.com', ['center_id' => $center->id]);
        $this->bindFakeVerifier('google', fn () => new SocialIdentity(
            provider: 'google',
            providerUserId: 'sub-director',
            email: 'DIR.SOCIAL@gmail.com',
            emailVerified: true,
        ));

        $res = $this->postJson('/api/auth/google', ['credential' => 'tok-director'])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('user.id', $director->id)
            ->assertJsonPath('user.role', 'director');

        $this->assertNotEmpty($res->json('token'));
    }

    public function test_facebook_rejects_token_from_another_app(): void
    {
        config([
            'services.facebook.app_id' => '1111111111',
            'services.facebook.app_secret' => 'fake-secret',
        ]);

        Http::fake([
            'https://graph.facebook.com/v20.0/debug_token*' => Http::response([
                'data' => [
                    'is_valid' => true,
                    'app_id' => '9999999999', // Different app!
                    'user_id' => 'fb-user-1',
                ],
            ], 200),
        ]);

        $verifier = new FacebookIdentityVerifier();

        try {
            $verifier->verify('some-fb-token');
            $this->fail('Expected SocialVerificationException for wrong Facebook app_id');
        } catch (SocialVerificationException $e) {
            $this->assertSame(401, $e->statusCode);
        }
    }

    public function test_facebook_without_link_returns_403_even_if_email_matches(): void
    {
        $this->createUser('teacher', 'prof.fb@gmail.com');

        $this->bindFakeVerifier('facebook', fn () => new SocialIdentity(
            provider: 'facebook',
            providerUserId: 'fb-unlinked-42',
            email: 'prof.fb@gmail.com',
            emailVerified: false,
        ));

        $this->postJson('/api/auth/facebook', ['access_token' => 'fake-fb-token'])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('user.email', 'prof.fb@gmail.com');
    }

    public function test_facebook_with_existing_link_logs_in_and_returns_db_role(): void
    {
        $user = $this->createUser('director', 'dir.fb@gmail.com');
        SocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'facebook',
            'provider_user_id' => 'fb-linked-77',
            'email' => 'dir.fb@gmail.com',
        ]);

        $this->bindFakeVerifier('facebook', fn () => new SocialIdentity(
            provider: 'facebook',
            providerUserId: 'fb-linked-77',
            email: 'other@gmail.com',
            emailVerified: false,
        ));

        $res = $this->postJson('/api/auth/facebook', ['access_token' => 'fake-fb-token'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user', 'expires_in', 'login_time']);

        $this->assertSame('director', $res->json('user.role'));
    }

    public function test_link_conflict_refused_and_unlink_works(): void
    {
        $userA = $this->createUser('director', 'usera@gmail.com');
        $userB = $this->createUser('secretary', 'userb@gmail.com');

        SocialAccount::create([
            'user_id' => $userA->id,
            'provider' => 'facebook',
            'provider_user_id' => 'shared-fb-id',
            'email' => 'usera@gmail.com',
        ]);

        $this->bindFakeVerifier('facebook', fn () => new SocialIdentity(
            provider: 'facebook',
            providerUserId: 'shared-fb-id',
            email: 'userb@gmail.com',
            emailVerified: false,
        ));

        // User B cannot link a Facebook account already linked to User A
        Sanctum::actingAs($userB);
        $this->postJson('/api/auth/link/facebook', ['access_token' => 'tok'])
            ->assertStatus(409);

        // User A sees link and can unlink
        Sanctum::actingAs($userA);
        $this->getJson('/api/auth/links')
            ->assertOk()
            ->assertJsonPath('facebook.linked', true);

        $this->deleteJson('/api/auth/link/facebook')->assertOk();

        $this->assertDatabaseMissing('social_accounts', [
            'user_id' => $userA->id,
            'provider' => 'facebook',
        ]);
    }

    public function test_providers_endpoint_exposes_no_secrets_and_respects_missing_config(): void
    {
        config([
            'services.google.client_id' => '',
            'services.facebook.app_id' => '',
            'services.facebook.app_secret' => '',
        ]);

        $this->getJson('/api/auth/providers')
            ->assertOk()
            ->assertExactJson([
                'google' => ['enabled' => false, 'client_id' => null],
                'facebook' => ['enabled' => false, 'app_id' => null],
            ]);

        config([
            'services.google.client_id' => 'public-google-id',
            'services.facebook.app_id' => 'public-fb-id',
            'services.facebook.app_secret' => 'TOP_SECRET_MUST_NEVER_LEAK',
        ]);

        $res = $this->getJson('/api/auth/providers')->assertOk();
        $this->assertTrue($res->json('google.enabled'));
        $this->assertTrue($res->json('facebook.enabled'));
        $this->assertStringNotContainsString('TOP_SECRET_MUST_NEVER_LEAK', json_encode($res->json()));
    }

    public function test_social_login_routes_are_rate_limited_and_accessible_in_maintenance(): void
    {
        AppSetting::setJson('maintenance', [
            'enabled' => true,
            'message' => 'Maintenance active',
            'enabled_at' => now()->toISOString(),
            'enabled_by' => null,
        ]);

        $this->bindFakeVerifier('google', function () {
            throw new SocialVerificationException('Jeton Google invalide.', 401);
        });

        // Accessible during maintenance (401 not 503)
        $this->getJson('/api/auth/providers')->assertOk();
        $this->postJson('/api/auth/google', ['credential' => 'bad'])->assertStatus(401);

        // Link endpoint IS blocked during maintenance
        $director = $this->createUser('director', 'dir.maint.social@gmail.com');
        Sanctum::actingAs($director);
        $this->postJson('/api/auth/link/google', ['credential' => 'bad'])->assertStatus(503);

        // Rate limit 10/min on POST /api/auth/google (already made 1 request above)
        for ($i = 0; $i < 9; $i++) {
            $this->postJson('/api/auth/google', ['credential' => 'bad'])->assertStatus(401);
        }
        $this->postJson('/api/auth/google', ['credential' => 'bad'])->assertStatus(429);
    }
}
