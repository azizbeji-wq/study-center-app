<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentSubjectEnrollment;
use App\Models\Teacher;
use App\Models\User;
use App\Services\TeacherPayoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email, ?array $permissions = null): User
    {
        return User::create([
            'name' => 'Test ' . ucfirst($role),
            'email' => $email,
            'password' => 'SecretPass123!',
            'role' => $role,
            'permissions' => $permissions,
            'is_active' => true,
        ]);
    }

    public function test_login_accepts_seeded_studycenter_domains_without_dns_check(): void
    {
        $this->makeUser('director', 'directeur@studycenter.com');
        $this->makeUser('secretary', 'secretaire@studycenter.tn');

        $this->postJson('/api/login', [
            'email' => 'directeur@studycenter.com',
            'password' => 'SecretPass123!',
        ])->assertOk()->assertJsonStructure(['token', 'user']);

        $this->postJson('/api/login', [
            'email' => 'secretaire@studycenter.tn',
            'password' => 'SecretPass123!',
        ])->assertOk()->assertJsonStructure(['token', 'user']);
    }

    public function test_x_droits_15_16_17_teacher_cannot_access_students_payments_or_daycare(): void
    {
        $teacher = $this->makeUser('teacher', 'prof@studycenter.tn');
        Sanctum::actingAs($teacher);

        // X-DROITS-15: /api/students
        $this->getJson('/api/students')->assertStatus(403);
        $this->postJson('/api/students', ['name' => 'Test'])->assertStatus(403);

        // X-DROITS-16: /api/payments & payment-dues
        $this->getJson('/api/payments')->assertStatus(403);
        $this->postJson('/api/payments', ['amount' => 100])->assertStatus(403);
        $this->getJson('/api/payment-dues')->assertStatus(403);
        $this->getJson('/api/payments/extract-teachers')->assertStatus(403);
        $this->getJson('/api/payments/extract-students')->assertStatus(403);

        // X-DROITS-17: /api/daycare
        $this->getJson('/api/daycare')->assertStatus(403);
        $this->postJson('/api/daycare', ['name' => 'Child'])->assertStatus(403);

        // Even with can_delete permission, teacher cannot delete students/payments/daycare
        $teacherWithDelete = $this->makeUser('teacher', 'prof.del@studycenter.tn', ['teacher_portal', 'can_delete']);
        Sanctum::actingAs($teacherWithDelete);
        $this->deleteJson('/api/students/1')->assertStatus(403);
        $this->deleteJson('/api/payments/1')->assertStatus(403);
        $this->deleteJson('/api/daycare/1')->assertStatus(403);
    }

    public function test_director_and_secretary_can_access_students_payments_and_daycare(): void
    {
        foreach (['director', 'secretary'] as $role) {
            $user = $this->makeUser($role, "{$role}.access@studycenter.tn");
            Sanctum::actingAs($user);

            $this->getJson('/api/students')->assertOk();
            $this->getJson('/api/payments')->assertOk();
            $this->getJson('/api/daycare')->assertOk();
        }
    }

    public function test_school_class_allows_mass_assignment_of_school_id(): void
    {
        $school = School::create(['name' => 'Ecole Primaire Test']);

        $schoolClass = SchoolClass::create([
            'school_id' => $school->id,
            'level' => 3,
            'section' => 'أ',
        ]);

        $this->assertDatabaseHas('school_classes', [
            'id' => $schoolClass->id,
            'school_id' => $school->id,
            'level' => 3,
            'section' => 'أ',
        ]);
    }

    public function test_dashboard_top_teachers_matches_teacher_payout_service(): void
    {
        $director = $this->makeUser('director', 'dir.payout@studycenter.tn');
        $student = Student::create([
            'name' => 'Ali Ben Salah',
            'level' => 'Bac Math',
            'phone' => '22112233',
            'parent_phone' => '55112233',
            'status' => 'active',
        ]);

        $tPct = Teacher::create([
            'name' => 'Prof Percentage',
            'subject' => 'Math',
            'phone' => '20000001',
            'email' => 'tpct@studycenter.tn',
            'weekly_lessons' => 4,
            'remuneration_type' => 'percentage',
            'rate_percentage' => 70,
            'salary_per_lesson' => 25,
        ]);
        $tCenter = Teacher::create([
            'name' => 'Prof Fixed Center',
            'subject' => 'Physique',
            'phone' => '20000002',
            'email' => 'tcenter@studycenter.tn',
            'weekly_lessons' => 3,
            'remuneration_type' => 'fixed_center',
            'center_fixed_per_student' => 25,
            'salary_per_lesson' => 25,
        ]);
        $tFixed = Teacher::create([
            'name' => 'Prof Fixed Student',
            'subject' => 'SVT',
            'phone' => '20000003',
            'email' => 'tfixed@studycenter.tn',
            'weekly_lessons' => 2,
            'remuneration_type' => 'fixed',
            'fixed_student_rate' => 45,
            'salary_per_lesson' => 25,
        ]);

        foreach ([$tPct, $tCenter, $tFixed] as $t) {
            StudentSubjectEnrollment::create([
                'student_id' => $student->id,
                'teacher_id' => $t->id,
                'subject_name' => $t->subject,
                'price_per_month' => 100,
                'price_per_session' => 25,
            ]);
        }

        Sanctum::actingAs($director);
        $topTeachers = collect($this->getJson('/api/stats')->assertOk()->json('topTeachers'))->keyBy('id');

        $payoutService = app(TeacherPayoutService::class);
        foreach ([$tPct, $tCenter, $tFixed] as $t) {
            $t->load('enrollments');
            $expected = $payoutService->formatTeacher($t);
            $actual = $topTeachers->get($t->id);

            $this->assertNotNull($actual);
            $this->assertSame((float) $expected['teacher_share'], (float) $actual['teacher_share'], "Mismatch teacher_share for {$t->name}");
            $this->assertSame((float) $expected['center_share'], (float) $actual['center_share'], "Mismatch center_share for {$t->name}");
            $this->assertSame((float) $expected['monthly_gross_revenue'], (float) $actual['monthly_gross_revenue'], "Mismatch gross revenue for {$t->name}");
        }
    }
}
