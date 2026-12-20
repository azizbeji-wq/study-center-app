<?php

namespace Tests\Feature;

use App\Models\Center;
use App\Models\User;
use App\Models\WhatsappAccessRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WhatsappAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('services.whatsapp.business_phone', '21620111222');
        Config::set('services.whatsapp.verify_token', 'my-meta-verify-token');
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

    public function test_initiate_for_existing_phone_returns_code_and_wa_link(): void
    {
        $center = $this->makeCenter('Centre Alpha', 'centre-alpha', true);
        User::create([
            'center_id' => $center->id,
            'name' => 'Prof Alpha',
            'email' => 'prof.alpha@gmail.com',
            'phone' => '+21622333444',
            'password' => Hash::make('StrongPass!234'),
            'role' => 'teacher',
            'is_active' => true,
        ]);

        $res = $this->postJson('/api/auth/whatsapp/initiate', [
            'phone' => '22 333 444',
        ]);

        $res->assertOk()
            ->assertJsonPath('status', 'pending_verification')
            ->assertJsonPath('expires_in', 180);

        $code = $res->json('code');
        $this->assertMatchesRegularExpression('/^LOGIN-[A-Z0-9]{5}$/', $code);
        $this->assertStringContainsString('https://wa.me/21620111222?text=' . $code, $res->json('wa_link'));
    }

    public function test_initiate_blocks_suspended_center_with_403(): void
    {
        $center = $this->makeCenter('Centre Suspendu', 'centre-suspendu', false);
        User::create([
            'center_id' => $center->id,
            'name' => 'Dir Suspendu',
            'email' => 'dir.suspendu@gmail.com',
            'phone' => '+21655111222',
            'password' => Hash::make('StrongPass!234'),
            'role' => 'director',
            'is_active' => true,
        ]);

        $this->postJson('/api/auth/whatsapp/initiate', [
            'phone' => '+21655111222',
        ])
            ->assertStatus(403)
            ->assertJsonFragment([
                'message' => 'Centre suspendu. Veuillez contacter le support technique.',
            ]);
    }

    public function test_meta_webhook_verifies_challenge_and_polling_returns_sanctum_token(): void
    {
        // 1. GET webhook verification
        $this->get('/api/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=my-meta-verify-token&hub.challenge=CHALLENGE123')
            ->assertOk()
            ->assertSeeText('CHALLENGE123');

        $center = $this->makeCenter('Centre Beta', 'centre-beta', true);
        $user = User::create([
            'center_id' => $center->id,
            'name' => 'Sec Beta',
            'email' => 'sec.beta@gmail.com',
            'phone' => '+21699888777',
            'password' => Hash::make('StrongPass!234'),
            'role' => 'secretary',
            'is_active' => true,
        ]);

        // 2. Initiate
        $init = $this->postJson('/api/auth/whatsapp/initiate', [
            'phone' => '+216 99 888 777',
        ])->assertOk();

        $code = $init->json('code');
        $challengeId = $init->json('challenge_id');

        // 3. Before webhook -> pending
        $this->getJson("/api/auth/whatsapp/status/{$challengeId}")
            ->assertOk()
            ->assertJsonPath('status', 'pending');

        // 4. Simulate incoming Meta Cloud API webhook
        $this->postJson('/api/webhooks/whatsapp', [
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'messages' => [[
                            'from' => '21699888777',
                            'text' => ['body' => $code],
                        ]],
                    ],
                ]],
            ]],
        ])->assertOk();

        // 5. Polling -> verified + token + center
        $poll = $this->getJson("/api/auth/whatsapp/status/{$challengeId}")
            ->assertOk()
            ->assertJsonPath('status', 'verified')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('center.name', 'Centre Beta');

        $this->assertNotEmpty($poll->json('token'));

        // 6. Replay must fail (expired/consumed)
        $this->getJson("/api/auth/whatsapp/status/{$challengeId}")
            ->assertOk()
            ->assertJsonPath('status', 'expired');
    }

    public function test_unknown_phone_returns_active_centers_and_handles_access_request_flow(): void
    {
        $centerA = $this->makeCenter('Centre A', 'centre-a', true);
        $centerB = $this->makeCenter('Centre B', 'centre-b', true);
        $inactiveCenter = $this->makeCenter('Centre Off', 'centre-off', false);

        $directorA = User::create([
            'center_id' => $centerA->id,
            'name' => 'Dir A',
            'email' => 'dir.a@gmail.com',
            'phone' => '+21621000001',
            'password' => Hash::make('StrongPass!234'),
            'role' => 'director',
            'is_active' => true,
        ]);

        $directorB = User::create([
            'center_id' => $centerB->id,
            'name' => 'Dir B',
            'email' => 'dir.b@gmail.com',
            'phone' => '+21621000002',
            'password' => Hash::make('StrongPass!234'),
            'role' => 'director',
            'is_active' => true,
        ]);

        // 1. Unknown phone -> active centers only
        $init = $this->postJson('/api/auth/whatsapp/initiate', [
            'phone' => '23 444 555',
        ])->assertOk()
            ->assertJsonPath('status', 'unknown_phone')
            ->assertJsonPath('phone', '+21623444555');

        $centerNames = collect($init->json('centers'))->pluck('name')->all();
        $this->assertContains('Centre A', $centerNames);
        $this->assertContains('Centre B', $centerNames);
        $this->assertNotContains('Centre Off', $centerNames);

        // 2. Submit access request
        $reqRes = $this->postJson('/api/auth/whatsapp/request-access', [
            'phone' => '23 444 555',
            'full_name' => 'Sarra Ben Youssef',
            'center_id' => $centerA->id,
            'requested_role' => 'teacher',
        ])->assertStatus(201);

        $requestId = $reqRes->json('request.id');

        // 3. Anti-spam duplicate pending -> 422
        $this->postJson('/api/auth/whatsapp/request-access', [
            'phone' => '+21623444555',
            'full_name' => 'Sarra Duplicate',
            'center_id' => $centerA->id,
            'requested_role' => 'secretary',
        ])->assertStatus(422);

        // 4. Isolation: Director B cannot see or approve Center A's request
        Sanctum::actingAs($directorB);
        $this->getJson('/api/whatsapp-access-requests?status=pending')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->postJson("/api/whatsapp-access-requests/{$requestId}/approve")
            ->assertStatus(404);

        // 5. Director A approves request (changing role to secretary)
        Sanctum::actingAs($directorA);
        $this->getJson('/api/whatsapp-access-requests?status=pending')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['full_name' => 'Sarra Ben Youssef']);

        $this->postJson("/api/whatsapp-access-requests/{$requestId}/approve", [
            'requested_role' => 'secretary',
        ])
            ->assertOk()
            ->assertJsonPath('user.role', 'secretary')
            ->assertJsonPath('user.center_id', $centerA->id);

        $this->assertDatabaseHas('whatsapp_access_requests', [
            'id' => $requestId,
            'status' => 'approved',
            'requested_role' => 'secretary',
            'reviewed_by' => $directorA->id,
        ]);

        $this->assertDatabaseHas('users', [
            'phone' => '+21623444555',
            'center_id' => $centerA->id,
            'role' => 'secretary',
        ]);
    }
}
