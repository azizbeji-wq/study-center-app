<?php

namespace Tests\Feature;

use App\Models\Center;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PerformanceCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function makeCenter(string $name, string $slug): Center
    {
        return Center::create([
            'name' => $name,
            'slug' => $slug,
            'is_active' => true,
        ]);
    }

    private function makeUser(Center $center, string $role, string $email): User
    {
        return User::create([
            'center_id' => $center->id,
            'name' => ucfirst($role) . ' ' . $center->name,
            'email' => $email,
            'password' => Hash::make('StrongPass!234'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_health_endpoints_return_ok(): void
    {
        $this->getJson('/api/health')->assertOk()->assertJson(['status' => 'ok']);
        $this->getJson('/')->assertOk()->assertJson(['status' => 'ok']);
    }

    public function test_stats_and_accounting_caches_isolate_centers_and_invalidate_on_mutations(): void
    {
        $centerA = $this->makeCenter('Centre Alpha', 'centre-alpha');
        $centerB = $this->makeCenter('Centre Beta', 'centre-beta');

        $directorA = $this->makeUser($centerA, 'director', 'dir.alpha@gmail.com');
        $directorB = $this->makeUser($centerB, 'director', 'dir.beta@gmail.com');
        $secretaryA = $this->makeUser($centerA, 'secretary', 'sec.alpha@gmail.com');

        Teacher::create([
            'center_id' => $centerA->id,
            'name' => 'Prof Alpha',
            'subject' => 'Mathématiques',
            'phone' => '20000011',
            'email' => 'prof.alpha@gmail.com',
            'weekly_lessons' => 4,
            'remuneration_type' => 'percentage',
            'rate_percentage' => 70,
        ]);

        // Seed initial student in Center A
        Sanctum::actingAs($directorA);
        $this->getJson('/api/stats')
            ->assertOk()
            ->assertJsonPath('stats.totalStudents', 0)
            ->assertJsonPath('topTeachers.0.teacher_share', 0);

        // Secretary must NOT see director financial fields even when director cache is warm
        Sanctum::actingAs($secretaryA);
        $secRes = $this->getJson('/api/stats')->assertOk();
        $this->assertArrayNotHasKey('teacher_share', $secRes->json('topTeachers.0'));

        // Center B must NOT see Center A data
        Sanctum::actingAs($directorB);
        $this->getJson('/api/stats')
            ->assertOk()
            ->assertJsonPath('stats.totalStudents', 0)
            ->assertJsonPath('stats.totalTeachers', 0);

        // Create a student in Center A -> invalidates Center A cache immediately
        Sanctum::actingAs($directorA);
        $this->postJson('/api/students', [
            'name' => 'Eleve Nouveau',
            'level' => '6ème',
            'phone' => '21111111',
            'status' => 'active',
        ])->assertCreated();

        $this->getJson('/api/stats')
            ->assertOk()
            ->assertJsonPath('stats.totalStudents', 1);

        // Center B still sees 0
        Sanctum::actingAs($directorB);
        $this->getJson('/api/stats')
            ->assertOk()
            ->assertJsonPath('stats.totalStudents', 0);

        // Accounting summary reflects new expense immediately after creation
        Sanctum::actingAs($directorA);
        $this->getJson('/api/accounting/summary')
            ->assertOk()
            ->assertJsonPath('kpis.totalExpenses', 0);

        $this->postJson('/api/accounting/expenses', [
            'title' => 'Loyer Test',
            'category' => 'loyer',
            'amount' => 500,
            'date' => now()->toDateString(),
            'payment_method' => 'especes',
        ])->assertCreated();

        $this->getJson('/api/accounting/summary')
            ->assertOk()
            ->assertJsonPath('kpis.totalExpenses', 500);

        // Delete expense -> cache invalidated again
        $expenseId = Expense::withoutGlobalScopes()->where('title', 'Loyer Test')->value('id');
        $this->deleteJson("/api/accounting/expenses/{$expenseId}")->assertOk();

        $this->getJson('/api/accounting/summary')
            ->assertOk()
            ->assertJsonPath('kpis.totalExpenses', 0);
    }

    public function test_student_attendance_and_group_endpoints_succeed_with_targeted_selects(): void
    {
        $center = $this->makeCenter('Centre Gamma', 'centre-gamma');
        $director = $this->makeUser($center, 'director', 'dir.gamma@gmail.com');

        $teacher = Teacher::create([
            'center_id' => $center->id,
            'name' => 'Prof Gamma',
            'subject' => 'Physique',
            'phone' => '22222222',
            'email' => 'prof.gamma@gmail.com',
            'weekly_lessons' => 3,
        ]);

        $student = Student::create([
            'center_id' => $center->id,
            'name' => 'Eleve Gamma',
            'level' => 'Bac',
            'phone' => '23333333',
            'status' => 'active',
        ]);

        Payment::create([
            'center_id' => $center->id,
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'student_name' => $student->name,
            'month' => '2026-12',
            'amount' => 100,
            'sessions_paid' => 4,
            'date' => now()->toDateString(),
            'status' => 'paid',
        ]);

        Sanctum::actingAs($director);

        $this->getJson('/api/students')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Eleve Gamma']);

        $this->getJson('/api/attendances')->assertOk();
        $this->getJson('/api/groups')->assertOk();
        $this->getJson('/api/payment-dues')->assertOk();
        $this->getJson('/api/teachers')->assertOk()->assertJsonFragment(['name' => 'Prof Gamma']);
    }
}
