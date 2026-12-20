<?php

namespace Tests\Feature;

use App\Models\Center;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\SocialAuth\SocialIdentity;
use App\Services\SocialAuth\SocialIdentityVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SocialAccessRequestTest extends TestCase
{
    use RefreshDatabase;

    private function fakeFacebookVerifier(SocialIdentity $identity): void
    {
        $this->app->instance('social.verifier.facebook', new class($identity) implements SocialIdentityVerifier {
            public function __construct(private SocialIdentity $identity) {}

            public function verify(string $token): SocialIdentity
            {
                return $this->identity;
            }
        });
    }

    private function makeCenter(string $name, string $slug, bool $isActive = true): Center
    {
        return Center::create([
            'name' => $name,
            'slug' => $slug,
            'city' => 'Tunis',
            'is_active' => $isActive,
        ]);
    }

    public function test_facebook_unknown_user_can_request_access_be_approved_and_login_directly(): void
    {
        $centerA = $this->makeCenter('Centre A', 'centre-a', true);
        $centerB = $this->makeCenter('Centre B', 'centre-b', true);
        $this->makeCenter('Centre Off', 'centre-off', false);

        $directorA = User::create([
            'center_id' => $centerA->id,
            'name' => 'Dir A',
            'email' => 'dir.a@gmail.com',
            'password' => Hash::make('StrongPass!234'),
            'role' => 'director',
            'is_active' => true,
        ]);

        $directorB = User::create([
            'center_id' => $centerB->id,
            'name' => 'Dir B',
            'email' => 'dir.b@gmail.com',
            'password' => Hash::make('StrongPass!234'),
            'role' => 'director',
            'is_active' => true,
        ]);

        $this->fakeFacebookVerifier(new SocialIdentity(
            provider: 'facebook',
            providerUserId: 'fb-123456',
            email: 'amina.fb@gmail.com',
            emailVerified: true,
            name: 'Amina Ben Salah'
        ));

        // 1. First Facebook login -> needs_registration + signup_token + active centers only
        $fbRes = $this->postJson('/api/auth/facebook', [
            'access_token' => 'fake-fb-token',
        ])->assertOk()
            ->assertJsonPath('status', 'needs_registration')
            ->assertJsonPath('provider', 'facebook')
            ->assertJsonPath('profile.name', 'Amina Ben Salah')
            ->assertJsonPath('profile.email', 'amina.fb@gmail.com');

        $signupToken = $fbRes->json('signup_token');
        $this->assertNotEmpty($signupToken);

        $centerNames = collect($fbRes->json('centers'))->pluck('name')->all();
        $this->assertContains('Centre A', $centerNames);
        $this->assertContains('Centre B', $centerNames);
        $this->assertNotContains('Centre Off', $centerNames);

        // 2. Submit access request
        $reqRes = $this->postJson('/api/auth/social/request-access', [
            'signup_token' => $signupToken,
            'center_id' => $centerA->id,
            'requested_role' => 'teacher',
            'phone' => '+216 22 333 444',
        ])->assertStatus(201);

        $requestId = $reqRes->json('request.id');

        // 3. Second Facebook login with same account -> still needs_registration with has_pending_request=true
        $fbRes2 = $this->postJson('/api/auth/facebook', [
            'access_token' => 'fake-fb-token',
        ])->assertOk()
            ->assertJsonPath('status', 'needs_registration')
            ->assertJsonPath('has_pending_request', true);

        // 4. Duplicate pending request -> 422 anti-spam
        $this->postJson('/api/auth/social/request-access', [
            'signup_token' => $fbRes2->json('signup_token'),
            'center_id' => $centerA->id,
            'requested_role' => 'secretary',
        ])->assertStatus(422);

        // 5. Isolation: Director B cannot see or approve Center A's request
        Sanctum::actingAs($directorB);
        $this->getJson('/api/social-access-requests?status=pending')
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->postJson("/api/social-access-requests/{$requestId}/approve")
            ->assertStatus(404);

        // 6. Director A approves -> creates User + social_accounts link
        Sanctum::actingAs($directorA);
        $this->getJson('/api/social-access-requests?status=pending')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['full_name' => 'Amina Ben Salah']);

        $this->postJson("/api/social-access-requests/{$requestId}/approve", [
            'requested_role' => 'secretary',
        ])
            ->assertOk()
            ->assertJsonPath('user.role', 'secretary')
            ->assertJsonPath('user.center_id', $centerA->id);

        $this->assertDatabaseHas('social_accounts', [
            'provider' => 'facebook',
            'provider_user_id' => 'fb-123456',
        ]);

        // 7. Direct Facebook login now succeeds!
        $loginRes = $this->postJson('/api/auth/facebook', [
            'access_token' => 'fake-fb-token',
        ])->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('user.email', 'amina.fb@gmail.com')
            ->assertJsonPath('center.name', 'Centre A');

        $this->assertNotEmpty($loginRes->json('token'));

        // 8. If Center A is suspended -> Facebook login returns 403
        $centerA->update(['is_active' => false]);
        $this->postJson('/api/auth/facebook', [
            'access_token' => 'fake-fb-token',
        ])->assertStatus(403)
            ->assertJsonFragment([
                'message' => 'Centre suspendu. Veuillez contacter le support technique.',
            ]);
    }
}
