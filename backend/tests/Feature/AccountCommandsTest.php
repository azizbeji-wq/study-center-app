<?php

namespace Tests\Feature;

use App\Mail\LoginVerificationCodeMail;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AccountCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_create_director_creates_active_account_and_logs_without_secret_or_full_email(): void
    {
        $password = 'StrongPassTest99';

        $this->artisan('account:create', ['role' => 'director'])
            ->expectsQuestion('Nom complet', 'Directeur Test')
            ->expectsQuestion('Adresse e-mail', 'Dir.Console@gmail.com')
            ->expectsQuestion('Mot de passe (min. 14 caractères, majuscule, minuscule et chiffre)', $password)
            ->expectsQuestion('Confirmez le mot de passe', $password)
            ->assertExitCode(0);

        $user = User::where('email', 'dir.console@gmail.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('director', $user->role);
        $this->assertTrue((bool) $user->is_active);
        $this->assertTrue(Hash::check($password, $user->password));

        $log = ActivityLog::where('action', 'created')->where('user_name', 'console')->latest('id')->first();
        $this->assertNotNull($log);
        $rawLog = json_encode($log->toArray());
        $this->assertStringNotContainsString($password, $rawLog);
        $this->assertStringNotContainsString('dir.console@gmail.com', $rawLog);
    }

    public function test_account_create_refuses_invalid_roles_passwords_and_emails(): void
    {
        // Developer refused
        $this->artisan('account:create', ['role' => 'developer'])->assertExitCode(1);

        // Unknown role refused
        $this->artisan('account:create', ['role' => 'superadmin'])->assertExitCode(1);

        // @studycenter.com refused
        $this->artisan('account:create', ['role' => 'director'])
            ->expectsQuestion('Nom complet', 'Demo')
            ->expectsQuestion('Adresse e-mail', 'demo@studycenter.com')
            ->assertExitCode(1);

        // Disposable/blocked email refused by RealEmail
        $this->artisan('account:create', ['role' => 'director'])
            ->expectsQuestion('Nom complet', 'Fake')
            ->expectsQuestion('Adresse e-mail', 'fake@yopmail.com')
            ->assertExitCode(1);

        // Duplicate email (case-insensitive) refused
        User::create([
            'name' => 'Existing',
            'email' => 'existing.user@gmail.com',
            'password' => 'StrongPassTest99',
            'role' => 'director',
            'is_active' => true,
        ]);

        $this->artisan('account:create', ['role' => 'secretary'])
            ->expectsQuestion('Nom complet', 'Dup')
            ->expectsQuestion('Adresse e-mail', 'EXISTING.USER@gmail.com')
            ->assertExitCode(1);

        // Password too short refused
        $this->artisan('account:create', ['role' => 'director'])
            ->expectsQuestion('Nom complet', 'Short')
            ->expectsQuestion('Adresse e-mail', 'short.pass@gmail.com')
            ->expectsQuestion('Mot de passe (min. 14 caractères, majuscule, minuscule et chiffre)', 'Short123')
            ->assertExitCode(1);

        // Password without digit refused
        $this->artisan('account:create', ['role' => 'director'])
            ->expectsQuestion('Nom complet', 'NoDigit')
            ->expectsQuestion('Adresse e-mail', 'nodigit.pass@gmail.com')
            ->expectsQuestion('Mot de passe (min. 14 caractères, majuscule, minuscule et chiffre)', 'NoDigitPasswordHere')
            ->assertExitCode(1);

        $this->assertDatabaseMissing('users', ['email' => 'short.pass@gmail.com']);
        $this->assertDatabaseMissing('users', ['email' => 'nodigit.pass@gmail.com']);
    }

    public function test_account_create_secretary_records_permissions_with_default_false(): void
    {
        $password = 'SecretaryPass999';

        $this->artisan('account:create', ['role' => 'secretary'])
            ->expectsQuestion('Nom complet', 'Secretaire Test')
            ->expectsQuestion('Adresse e-mail', 'sec.console@gmail.com')
            ->expectsQuestion('Mot de passe (min. 14 caractères, majuscule, minuscule et chiffre)', $password)
            ->expectsQuestion('Confirmez le mot de passe', $password)
            ->expectsConfirmation('Autoriser la suppression (can_delete) ?', 'no')
            ->expectsConfirmation('Autoriser la comptabilité et les rapports (reports) ?', 'yes')
            ->assertExitCode(0);

        $user = User::where('email', 'sec.console@gmail.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('secretary', $user->role);
        $this->assertFalse($user->hasPermission('can_delete'));
        $this->assertTrue($user->hasPermission('reports'));
    }

    public function test_deactivate_demo_dry_run_modifies_nothing(): void
    {
        $demo = User::create([
            'name' => 'Demo Dir',
            'email' => 'director@studycenter.com',
            'password' => 'StrongPassTest99',
            'role' => 'director',
            'is_active' => true,
        ]);

        $this->artisan('account:deactivate-demo')->assertExitCode(0);

        $this->assertTrue((bool) $demo->fresh()->is_active);
    }

    public function test_deactivate_demo_apply_refused_without_other_active_director(): void
    {
        $demo = User::create([
            'name' => 'Demo Dir',
            'email' => 'director@studycenter.com',
            'password' => 'StrongPassTest99',
            'role' => 'director',
            'is_active' => true,
        ]);

        $this->artisan('account:deactivate-demo', ['--apply' => true])->assertExitCode(1);

        $this->assertTrue((bool) $demo->fresh()->is_active);
    }

    public function test_deactivate_demo_apply_deactivates_revokes_tokens_is_idempotent_and_preserves_real_accounts(): void
    {
        $realDir = User::create([
            'name' => 'Real Director',
            'email' => 'real.director@gmail.com',
            'password' => 'StrongPassTest99',
            'role' => 'director',
            'is_active' => true,
        ]);
        $realDir->createToken('keep-me');

        $demoDir = User::create([
            'name' => 'Demo Dir',
            'email' => 'director@studycenter.com',
            'password' => 'StrongPassTest99',
            'role' => 'director',
            'is_active' => true,
        ]);
        $demoDir->createToken('revoke-1');

        $demoSec = User::create([
            'name' => 'Demo Sec',
            'email' => 'secretary@studycenter.com',
            'password' => 'StrongPassTest99',
            'role' => 'secretary',
            'is_active' => true,
        ]);
        $demoSec->createToken('revoke-2');

        $this->artisan('account:deactivate-demo', ['--apply' => true])
            ->expectsConfirmation('Confirmer la désactivation de 2 compte(s) de démonstration et la révocation de leurs jetons ?', 'yes')
            ->assertExitCode(0);

        // Demo accounts kept in DB, deactivated, tokens revoked
        $this->assertDatabaseHas('users', ['id' => $demoDir->id, 'is_active' => false]);
        $this->assertDatabaseHas('users', ['id' => $demoSec->id, 'is_active' => false]);
        $this->assertSame(0, $demoDir->tokens()->count());
        $this->assertSame(0, $demoSec->tokens()->count());

        // Real director untouched
        $this->assertTrue((bool) $realDir->fresh()->is_active);
        $this->assertSame(1, $realDir->tokens()->count());

        // ActivityLog recorded per deactivated account
        $this->assertSame(2, ActivityLog::where('action', 'demo_deactivated')->count());

        // Idempotent second run
        $this->artisan('account:deactivate-demo', ['--apply' => true])->assertExitCode(0);
        $this->assertSame(2, ActivityLog::where('action', 'demo_deactivated')->count());
    }

    public function test_account_created_by_command_can_login_with_email_code(): void
    {
        Mail::fake();
        $password = 'LoginFlowPass999';

        $this->artisan('account:create', ['role' => 'director'])
            ->expectsQuestion('Nom complet', 'Director Login')
            ->expectsQuestion('Adresse e-mail', 'director.login@gmail.com')
            ->expectsQuestion('Mot de passe (min. 14 caractères, majuscule, minuscule et chiffre)', $password)
            ->expectsQuestion('Confirmez le mot de passe', $password)
            ->assertExitCode(0);

        $loginRes = $this->postJson('/api/login', [
            'email' => 'director.login@gmail.com',
            'password' => $password,
        ])->assertOk();

        $this->assertTrue($loginRes->json('requires_verification'));

        $sentCode = null;
        Mail::assertSent(LoginVerificationCodeMail::class, function (LoginVerificationCodeMail $mail) use (&$sentCode) {
            $sentCode = $mail->code;
            return true;
        });

        $this->assertNotNull($sentCode);

        $verifyRes = $this->postJson('/api/login/verify', [
            'challenge_token' => $loginRes->json('challenge_token'),
            'code' => $sentCode,
        ])->assertOk();

        $this->assertSame('director', $verifyRes->json('user.role'));
        $this->assertNotEmpty($verifyRes->json('token'));
    }
}
