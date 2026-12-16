<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ParentContactApiTest extends TestCase
{
    use RefreshDatabase;

    private User $teacherUser;
    private Teacher $teacher;
    private User $otherTeacherUser;
    private Teacher $otherTeacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacherUser = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
        $this->teacher = Teacher::factory()->create(['user_id' => $this->teacherUser->id]);

        $this->otherTeacherUser = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
        $this->otherTeacher = Teacher::factory()->create(['user_id' => $this->otherTeacherUser->id]);
    }

    public function test_unauthenticated_cannot_access_last_session_absences(): void
    {
        $this->getJson('/api/teacher/last-session-absences')->assertStatus(401);
    }

    public function test_teacher_receives_only_first_name_group_and_parent_phone_without_payment_data(): void
    {
        $absentStudent = Student::factory()->create([
            'name' => 'Youssef Ben Ali',
            'parent_phone' => '22 333 444',
            'base_fee' => 150,
            'remise' => 20,
            'is_remise' => true,
        ]);
        $presentStudent = Student::factory()->create([
            'name' => 'Amira Trabelsi',
            'parent_phone' => '55 666 777',
        ]);

        // Ancienne séance (ne doit pas remonter)
        Attendance::create([
            'student_id' => $presentStudent->id,
            'teacher_id' => $this->teacher->id,
            'group_name' => 'Groupe Math',
            'subject_name' => 'Mathématiques',
            'session_date' => '2026-12-01',
            'status' => 'absent',
        ]);

        // Dernière séance
        Attendance::create([
            'student_id' => $absentStudent->id,
            'teacher_id' => $this->teacher->id,
            'group_name' => 'Groupe Math',
            'subject_name' => 'Mathématiques',
            'session_date' => '2026-12-12',
            'status' => 'absent',
        ]);
        Attendance::create([
            'student_id' => $presentStudent->id,
            'teacher_id' => $this->teacher->id,
            'group_name' => 'Groupe Math',
            'subject_name' => 'Mathématiques',
            'session_date' => '2026-12-12',
            'status' => 'present',
        ]);

        Sanctum::actingAs($this->teacherUser);

        $response = $this->getJson('/api/teacher/last-session-absences');
        $response->assertStatus(200)
            ->assertJsonPath('session_date', '2026-12-12')
            ->assertJsonCount(1, 'absences')
            ->assertJsonPath('absences.0.first_name', 'Youssef')
            ->assertJsonPath('absences.0.group_name', 'Groupe Math')
            ->assertJsonPath('absences.0.parent_phone', '22 333 444');

        // Aucune donnée de paiement ni nom de famille complet
        $first = $response->json('absences.0');
        $this->assertArrayNotHasKey('base_fee', $first);
        $this->assertArrayNotHasKey('remise', $first);
        $this->assertArrayNotHasKey('is_remise', $first);
        $this->assertArrayNotHasKey('discount_type', $first);
        $this->assertArrayNotHasKey('name', $first);
    }

    public function test_another_teacher_cannot_obtain_parent_phone_numbers(): void
    {
        $student = Student::factory()->create([
            'name' => 'Sami Gharbi',
            'parent_phone' => '99 888 777',
        ]);

        Attendance::create([
            'student_id' => $student->id,
            'teacher_id' => $this->teacher->id,
            'group_name' => 'Groupe Math',
            'subject_name' => 'Mathématiques',
            'session_date' => '2026-12-12',
            'status' => 'absent',
        ]);

        Sanctum::actingAs($this->otherTeacherUser);

        $response = $this->getJson('/api/teacher/last-session-absences');
        $response->assertStatus(200)
            ->assertJsonCount(0, 'absences')
            ->assertDontSee('99 888 777')
            ->assertDontSee('Sami');
    }
}
