<?php

namespace Tests\Feature;

use App\Mail\LoginVerificationCodeMail;
use App\Models\LoginVerificationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Happy Path : Connexion directe par e-mail + mot de passe -> jeton Sanctum (sans code OTP par e-mail).
     */
    public function test_user_can_login_with_valid_credentials_and_email_verification_code(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'directeur@gmail.com',
            'password' => Hash::make('secret1234'),
            'role' => 'director',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'directeur@gmail.com',
            'password' => 'secret1234',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'user' => [
                    'id',
                    'name',
                    'role',
                    'email',
                    'permissions',
                ],
                'token',
                'expires_in',
                'login_time',
            ])
            ->assertJson([
                'status' => 'success',
                'user' => [
                    'email' => 'directeur@gmail.com',
                    'role' => 'director',
                ],
            ]);

        Mail::assertNothingSent();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'login',
        ]);
    }

    /**
     * Sécurité : Un code de vérification incorrect est rejeté et finit par bloquer le challenge.
     */
    public function test_verify_code_rejects_wrong_code_and_locks_after_max_attempts(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'secretaire@gmail.com',
            'password' => Hash::make('secret1234'),
            'role' => 'secretary',
            'is_active' => true,
        ]);

        $challenge = bin2hex(random_bytes(32));
        LoginVerificationCode::create([
            'user_id' => $user->id,
            'challenge_token' => $challenge,
            'code_hash' => Hash::make('123456'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
        ]);

        for ($i = 1; $i <= 4; $i++) {
            $this->postJson('/api/login/verify', [
                'challenge_token' => $challenge,
                'code' => '000000',
            ])->assertStatus(422);
        }

        // 5ème erreur -> verrouillage (429)
        $this->postJson('/api/login/verify', [
            'challenge_token' => $challenge,
            'code' => '000000',
        ])->assertStatus(429);
    }

    /**
     * Sécurité : Un code expiré est refusé.
     */
    public function test_verify_code_rejects_expired_code(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'prof@gmail.com',
            'password' => Hash::make('secret1234'),
            'role' => 'teacher',
            'is_active' => true,
        ]);

        $challenge = bin2hex(random_bytes(32));
        LoginVerificationCode::create([
            'user_id' => $user->id,
            'challenge_token' => $challenge,
            'code_hash' => Hash::make('654321'),
            'attempts' => 0,
            'expires_at' => now()->subMinute(),
        ]);

        $this->postJson('/api/login/verify', [
            'challenge_token' => $challenge,
            'code' => '654321',
        ])->assertStatus(422);
    }

    /**
     * Renvoi d'un nouveau code après délai.
     */
    public function test_user_can_resend_verification_code_after_cooldown(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'resend@gmail.com',
            'password' => Hash::make('secret1234'),
            'role' => 'secretary',
            'is_active' => true,
        ]);

        $challenge = bin2hex(random_bytes(32));
        LoginVerificationCode::create([
            'user_id' => $user->id,
            'challenge_token' => $challenge,
            'code_hash' => Hash::make('111111'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
        ]);

        // Cooldown actif immédiatement
        $this->postJson('/api/login/resend', [
            'challenge_token' => $challenge,
        ])->assertStatus(429);

        // Simuler 31 secondes écoulées
        LoginVerificationCode::where('challenge_token', $challenge)
            ->update(['created_at' => now()->subSeconds(31)]);

        $resend = $this->postJson('/api/login/resend', [
            'challenge_token' => $challenge,
        ]);

        $resend->assertStatus(200)
            ->assertJson(['requires_verification' => true])
            ->assertJsonStructure(['challenge_token', 'masked_email']);

        $newCode = null;
        Mail::assertSent(LoginVerificationCodeMail::class, function (LoginVerificationCodeMail $mail) use (&$newCode) {
            $newCode = $mail->code;
            return true;
        });

        $this->postJson('/api/login/verify', [
            'challenge_token' => $resend->json('challenge_token'),
            'code' => $newCode,
        ])->assertStatus(200)->assertJsonStructure(['token']);
    }

    /**
     * Authentification (401) : Échec de connexion avec mot de passe erroné.
     */
    public function test_login_fails_with_invalid_password(): void
    {
        Mail::fake();

        User::factory()->create([
            'email' => 'user@gmail.com',
            'password' => Hash::make('secret1234'),
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'user@gmail.com',
            'password' => 'mauvais_mdp',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Adresse email ou mot de passe incorrect.',
            ]);
        Mail::assertNothingSent();
    }

    /**
     * Authentification (401) : Échec avec utilisateur inexistant.
     */
    public function test_login_fails_with_non_existent_email(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/login', [
            'email' => 'inexistant@gmail.com',
            'password' => 'secret1234',
        ]);

        $response->assertStatus(401);
        Mail::assertNothingSent();
    }

    /**
     * Autorisation / Sécurité (403) : Compte désactivé par la direction.
     */
    public function test_deactivated_user_cannot_login(): void
    {
        Mail::fake();

        User::factory()->create([
            'email' => 'desactive@gmail.com',
            'password' => Hash::make('secret1234'),
            'role' => 'secretary',
            'is_active' => false,
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'desactive@gmail.com',
            'password' => 'secret1234',
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Ce compte a été désactivé par la direction. Veuillez contacter le Directeur.',
            ]);
        Mail::assertNothingSent();
    }

    /**
     * Validation (422) : Refus des adresses fictives, de démo ou jetables lors de la connexion.
     */
    public function test_login_rejects_disposable_or_fake_email_domains(): void
    {
        Mail::fake();

        foreach (['demo@yopmail.com', 'test@mailinator.com', 'director@studycenter.com', 'admin@example.com'] as $fakeEmail) {
            $response = $this->postJson('/api/login', [
                'email' => $fakeEmail,
                'password' => 'secret1234',
            ]);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['email']);
        }

        Mail::assertNothingSent();
    }

    /**
     * Happy Path : Déconnexion réussie pour un utilisateur authentifié.
     */
    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/logout');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Déconnecté avec succès',
            ]);
    }

    /**
     * Authentification (401) : Déconnexion refusée pour un invité non authentifié.
     */
    public function test_unauthenticated_user_cannot_logout(): void
    {
        $response = $this->postJson('/api/logout');

        $response->assertStatus(401);
    }
}
