<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\Attendance;
use App\Models\ErrorEvent;
use App\Models\Expense;
use App\Models\Group;
use App\Models\MonthlyClosing;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudentSubjectEnrollment;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeveloperSupportApiTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $role, string $email, array $extra = []): User
    {
        return User::create(array_merge([
            'name' => 'User ' . $role,
            'email' => $email,
            'password' => 'StrongTestPass!234',
            'role' => $role,
            'permissions' => $role === 'developer' ? [] : null,
            'is_active' => true,
        ], $extra));
    }

    public function test_dev_routes_require_developer_role(): void
    {
        $devRoutes = [
            ['GET', '/api/dev/health'],
            ['POST', '/api/dev/health/gemini-test'],
            ['GET', '/api/dev/errors'],
            ['GET', '/api/dev/integrity'],
            ['GET', '/api/dev/integrity/demo_accounts_active'],
            ['GET', '/api/dev/audit'],
            ['GET', '/api/dev/maintenance'],
            ['PUT', '/api/dev/maintenance'],
            ['PUT', '/api/dev/backup-date'],
        ];

        // Anonymous -> 401
        foreach ($devRoutes as [$method, $uri]) {
            $this->json($method, $uri)->assertStatus(401);
        }

        // Director, Secretary, Teacher -> 403
        foreach (['director', 'secretary', 'teacher'] as $role) {
            $user = $this->createUserWithRole($role, "{$role}.check@gmail.com");
            Sanctum::actingAs($user);
            foreach ($devRoutes as [$method, $uri]) {
                $this->json($method, $uri)->assertStatus(403);
            }
        }

        // Developer -> 200 on GET routes
        $dev = $this->createUserWithRole('developer', 'dev.support@gmail.com');
        Sanctum::actingAs($dev);
        Http::fake(['*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'pong']]]]]], 200)]);

        $this->getJson('/api/dev/health')->assertOk();
        $this->postJson('/api/dev/health/gemini-test')->assertOk();
        $this->getJson('/api/dev/errors')->assertOk();
        $this->getJson('/api/dev/integrity')->assertOk();
        $this->getJson('/api/dev/integrity/demo_accounts_active')->assertOk();
        $this->getJson('/api/dev/audit')->assertOk();
        $this->getJson('/api/dev/maintenance')->assertOk();
        $this->putJson('/api/dev/maintenance', ['enabled' => false, 'message' => 'Test'])->assertOk();
        $this->putJson('/api/dev/backup-date', ['date' => now()->toDateString()])->assertOk();
    }

    public function test_developer_cannot_access_business_routes(): void
    {
        $dev = $this->createUserWithRole('developer', 'dev.nobiz@gmail.com');
        Sanctum::actingAs($dev);

        $this->getJson('/api/payments')->assertStatus(403);
        $this->getJson('/api/students')->assertStatus(403);
        $this->getJson('/api/teachers')->assertStatus(403);
        $this->getJson('/api/users')->assertStatus(403);
        $this->getJson('/api/accounting/summary')->assertStatus(403);
        $this->getJson('/api/stats')->assertStatus(403);
    }

    public function test_integrity_checks_detect_anomalies_and_hide_personal_data(): void
    {
        $dev = $this->createUserWithRole('developer', 'dev.integrity@gmail.com');
        Sanctum::actingAs($dev);

        // Clean baseline
        $clean = $this->getJson('/api/dev/integrity')->assertOk()->json('checks');
        foreach ($clean as $check) {
            $this->assertSame(0, $check['count'], "Expected 0 on clean DB for {$check['id']}");
        }

        // Receipt check must be not_applicable when receipt_number column does not exist
        if (! Schema::hasColumn('payments', 'receipt_number')) {
            $receiptCheck = $this->getJson('/api/dev/integrity/payments_receipt_issues')->assertOk()->json();
            $this->assertSame('not_applicable', $receiptCheck['status']);
            $this->assertSame(0, $receiptCheck['count']);
        }

        // Create healthy teacher, subject, student, group
        $subject = Subject::create(['name' => 'Mathématiques', 'slug' => 'mathematiques', 'default_price_per_session' => 25]);
        $teacher = Teacher::create([
            'name' => 'Prof SecretName',
            'email' => 'prof.secret@gmail.com',
            'phone' => '22334455',
            'subject' => 'Mathématiques',
            'subject_id' => $subject->id,
            'weekly_lessons' => 4,
            'salary_per_lesson' => 30,
        ]);
        $student = Student::create([
            'name' => 'Eleve SecretName',
            'level' => 'Bac Math',
            'phone' => '99887766',
            'parent_phone' => '55443322',
            'status' => 'active',
        ]);
        $group = Group::create([
            'name' => 'Bac-Math-A',
            'level' => 'Bac Math',
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
        ]);

        // 1. Student in group without enrollment
        DB::table('group_student')->insert([
            'group_id' => $group->id,
            'student_id' => $student->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Incomplete enrollment (no price, no subject)
        StudentSubjectEnrollment::create([
            'student_id' => $student->id,
            'subject_name' => '',
            'subject_id' => null,
            'teacher_id' => $teacher->id,
            'group_name' => 'Other-Group',
            'price_per_month' => 0,
            'price_per_session' => 0,
        ]);

        // 4. Orphan attendance (missing group)
        Attendance::create([
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'group_name' => 'Groupe-Inexistant-XYZ',
            'subject_name' => 'Mathématiques',
            'session_date' => '2026-12-10',
            'status' => 'present',
        ]);

        // 5. Active demo account
        $this->createUserWithRole('secretary', 'demo.user@studycenter.com', ['name' => 'Demo SecretName']);

        // 6. Monthly closing mismatch
        Payment::create([
            'student_id' => $student->id,
            'student_name' => $student->name,
            'month' => '2026-11',
            'amount' => 150,
            'date' => '2026-11-10',
            'status' => 'paid',
        ]);
        Expense::create([
            'title' => 'Loyer',
            'category' => 'loyer',
            'amount' => 50,
            'date' => '2026-11-05',
            'payment_method' => 'especes',
        ]);
        MonthlyClosing::create([
            'month' => '2026-11',
            'total_revenue' => 999,
            'total_expenses' => 10,
            'total_teacher_payouts' => 0,
            'net_profit' => 989,
            'closed_at' => now(),
            'is_closed' => true,
        ]);

        $expectedAnomalies = [
            'students_in_group_without_enrollment',
            'enrollments_incomplete',
            'attendances_orphan',
            'demo_accounts_active',
            'monthly_closings_mismatch',
        ];

        foreach ($expectedAnomalies as $checkId) {
            $detail = $this->getJson("/api/dev/integrity/{$checkId}")->assertOk();
            $this->assertGreaterThan(0, $detail->json('count'), "Expected anomaly detected for {$checkId}");
            $raw = json_encode($detail->json('sample'));
            $this->assertStringNotContainsString('SecretName', $raw);
            $this->assertStringNotContainsString('99887766', $raw);
            $this->assertStringNotContainsString('55443322', $raw);
            $this->assertStringNotContainsString('22334455', $raw);
            $this->assertStringNotContainsString('@studycenter.com', $raw);
        }
    }

    public function test_maintenance_mode_blocks_non_developers_and_fails_open(): void
    {
        $director = $this->createUserWithRole('director', 'dir.maint@gmail.com');
        $dev = $this->createUserWithRole('developer', 'dev.maint@gmail.com');

        // Enable maintenance
        AppSetting::setJson('maintenance', [
            'enabled' => true,
            'message' => 'Intervention en cours jusqu\'à 18h.',
            'enabled_at' => now()->toISOString(),
            'enabled_by' => $dev->id,
        ], $dev->id);

        // Public status endpoint returns ONLY maintenance and message
        $status = $this->getJson('/api/system/status')->assertOk();
        $this->assertSame(['maintenance', 'message'], array_keys($status->json()));
        $this->assertTrue($status->json('maintenance'));
        $this->assertSame('Intervention en cours jusqu\'à 18h.', $status->json('message'));

        // /up passes
        $this->get('/up')->assertOk();

        // /api/login is not blocked by 503
        $loginRes = $this->postJson('/api/login', ['email' => 'notreal@gmail.com', 'password' => 'wrong']);
        $this->assertNotSame(503, $loginRes->status());

        // /api/logout is not blocked by 503
        $logoutToken = $director->createToken('logout_test')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer ' . $logoutToken)
            ->postJson('/api/logout')
            ->assertOk();

        // Director receives 503 with message
        Sanctum::actingAs($director);
        $this->getJson('/api/students')
            ->assertStatus(503)
            ->assertJson([
                'maintenance' => true,
                'message' => 'Intervention en cours jusqu\'à 18h.',
            ]);

        // Developer passes through maintenance
        Sanctum::actingAs($dev);
        $this->getJson('/api/dev/maintenance')->assertOk();

        // Disable maintenance -> director works again
        $this->putJson('/api/dev/maintenance', ['enabled' => false, 'message' => null])->assertOk();
        Sanctum::actingAs($director);
        $this->getJson('/api/students')->assertOk();

        // If app_settings table is missing, middleware fails open
        Schema::dropIfExists('app_settings');
        $this->getJson('/api/students')->assertOk();
    }

    public function test_maintenance_fails_open_when_reading_app_settings_throws(): void
    {
        $director = $this->createUserWithRole('director', 'dir.maint.err@gmail.com');
        Sanctum::actingAs($director);

        Schema::shouldReceive('hasTable')
            ->with('app_settings')
            ->once()
            ->andThrow(new \RuntimeException('Simulated DB failure'));

        $this->getJson('/api/students')->assertOk();
    }

    public function test_error_events_sanitize_secrets_and_prune_to_500(): void
    {
        $sanitized = ErrorEvent::sanitizeMessage(
            'DB failed postgres://admin:supersecret@host/db password=mySecretValue token=abc123def api_key=AIzaSy12345678901234567890123456'
        );

        $this->assertStringNotContainsString('supersecret', $sanitized);
        $this->assertStringNotContainsString('mySecretValue', $sanitized);
        $this->assertStringNotContainsString('abc123def', $sanitized);
        $this->assertStringNotContainsString('AIzaSy12345678901234567890123456', $sanitized);
        $this->assertStringContainsString('[REDACTED]', $sanitized);

        // Insert 505 events and prune to 500
        $rows = [];
        for ($i = 1; $i <= 505; $i++) {
            $rows[] = [
                'occurred_at' => now(),
                'exception_class' => 'RuntimeException',
                'message' => "Error {$i}",
                'route' => 'GET /api/test',
                'status_code' => 500,
            ];
        }
        DB::table('error_events')->insert($rows);
        ErrorEvent::pruneToLimit(500);

        $this->assertSame(500, ErrorEvent::count());
        $this->assertDatabaseMissing('error_events', ['message' => 'Error 1']);
        $this->assertDatabaseHas('error_events', ['message' => 'Error 505']);
    }

    public function test_director_sees_developer_account_readonly_and_activity_log_records_writes(): void
    {
        $director = $this->createUserWithRole('director', 'dir.view@gmail.com');
        $dev = $this->createUserWithRole('developer', 'dev.readonly@gmail.com');

        // Developer performs write -> recorded in ActivityLog with actor role
        Sanctum::actingAs($dev);
        $this->putJson('/api/dev/backup-date', ['date' => '2026-12-18'])->assertOk();
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $dev->id,
            'user_role' => 'developer',
            'type' => 'maintenance',
            'action' => 'backup_date_updated',
        ]);

        // Audit endpoint masks emails and phones
        ActivityLog::record($dev, 'general', 'note', 'Contact test@example.com ou +216 98 765 432');
        $audit = $this->getJson('/api/dev/audit')->assertOk()->json('data');
        $auditRaw = json_encode($audit);
        $this->assertStringNotContainsString('test@example.com', $auditRaw);
        $this->assertStringNotContainsString('98 765 432', $auditRaw);

        // Director sees developer in users list as read-only
        Sanctum::actingAs($director);
        $list = $this->getJson('/api/users')->assertOk()->json();
        $devRow = collect($list)->firstWhere('id', $dev->id);
        $this->assertNotNull($devRow);
        $this->assertTrue($devRow['is_readonly']);

        // Director cannot update, reset password, or delete developer
        $this->putJson("/api/users/{$dev->id}", [
            'name' => 'Hacked',
            'email' => 'dev.readonly@gmail.com',
            'role' => 'secretary',
        ])->assertStatus(403);

        $this->postJson("/api/users/{$dev->id}/reset-password", [
            'password' => 'NewPassword12345',
        ])->assertStatus(403);

        $this->deleteJson("/api/users/{$dev->id}")->assertStatus(403);
    }

    public function test_dev_allowed_ips_blocks_unauthorized_ip(): void
    {
        config(['dev.allowed_ips' => '10.0.0.1, 10.0.0.2']);
        $dev = $this->createUserWithRole('developer', 'dev.ip@gmail.com');
        Sanctum::actingAs($dev);

        $this->getJson('/api/dev/health', ['REMOTE_ADDR' => '192.168.1.99'])->assertStatus(403);

        // Empty list => no filtering
        config(['dev.allowed_ips' => '']);
        $this->getJson('/api/dev/health', ['REMOTE_ADDR' => '192.168.1.99'])->assertOk();
    }

    public function test_developer_session_expires_after_30_minutes_inactivity(): void
    {
        $dev = $this->createUserWithRole('developer', 'dev.timeout@gmail.com');
        $plainToken = $dev->createToken('auth_token', ['*'], now()->addMinutes(60))->plainTextToken;
        $tokenModel = $dev->tokens()->first();
        $tokenModel->forceFill(['last_used_at' => now()->subMinutes(31)])->save();

        $this->withHeader('Authorization', 'Bearer ' . $plainToken)
            ->getJson('/api/dev/health')
            ->assertStatus(401);
    }

    public function test_developer_session_timeout_does_not_apply_to_other_roles(): void
    {
        foreach (['director', 'secretary', 'teacher'] as $role) {
            $user = $this->createUserWithRole($role, "{$role}.notimeout@gmail.com");
            $plainToken = $user->createToken('auth_token', ['*'], now()->addMinutes(120))->plainTextToken;
            $user->tokens()->first()->forceFill(['last_used_at' => now()->subMinutes(31)])->save();

            $this->withHeader('Authorization', 'Bearer ' . $plainToken)
                ->getJson('/api/profile')
                ->assertOk();
        }
    }

    public function test_create_developer_account_command_validation(): void
    {
        $this->createUserWithRole('director', 'existing@gmail.com');

        // Duplicate email refused
        $this->artisan('dev:create-account')
            ->expectsQuestion('Adresse e-mail du compte developer', 'existing@gmail.com')
            ->assertExitCode(1);

        // Short password refused
        $this->artisan('dev:create-account')
            ->expectsQuestion('Adresse e-mail du compte developer', 'newdev@gmail.com')
            ->expectsQuestion('Mot de passe (minimum 14 caractères)', 'short123')
            ->assertExitCode(1);

        $this->assertDatabaseMissing('users', ['email' => 'newdev@gmail.com']);
    }
}
