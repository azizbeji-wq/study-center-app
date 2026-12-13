<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\ScheduleRequest;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ScheduleRequestApiTest extends TestCase
{
    use RefreshDatabase;

    private User $teacherUser;
    private Teacher $teacher;
    private User $otherTeacherUser;
    private Teacher $otherTeacher;
    private User $director;
    private User $secretary;
    private Group $group;
    private Group $otherGroup;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacherUser = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
        $this->teacher = Teacher::factory()->create(['user_id' => $this->teacherUser->id]);

        $this->otherTeacherUser = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
        $this->otherTeacher = Teacher::factory()->create(['user_id' => $this->otherTeacherUser->id]);

        $this->director = User::factory()->create(['role' => 'director', 'is_active' => true]);
        $this->secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

        $this->group = Group::create([
            'name' => 'Groupe Bac Math',
            'level' => 'Baccalauréat',
            'teacher_id' => $this->teacher->id,
            'max_capacity' => 20,
        ]);

        $this->otherGroup = Group::create([
            'name' => 'Groupe Physique 3ème',
            'level' => '3ème Année',
            'teacher_id' => $this->otherTeacher->id,
            'max_capacity' => 20,
        ]);
    }

    public function test_unauthenticated_cannot_access_schedule_requests(): void
    {
        $this->getJson('/api/schedule-requests')->assertStatus(401);
        $this->postJson('/api/schedule-requests', [])->assertStatus(401);
        $this->patchJson('/api/schedule-requests/1', ['status' => 'acceptée'])->assertStatus(401);
    }

    public function test_teacher_can_create_request_for_own_group_only(): void
    {
        Sanctum::actingAs($this->teacherUser);

        $this->postJson('/api/schedule-requests', [
            'group_id' => $this->group->id,
            'session_date' => '2026-12-20',
            'type' => 'report',
            'reason' => 'Empêchement médical.',
        ])->assertStatus(201)
            ->assertJsonPath('request.status', 'en_attente')
            ->assertJsonPath('request.type', 'report');

        $this->postJson('/api/schedule-requests', [
            'group_id' => $this->otherGroup->id,
            'session_date' => '2026-12-20',
            'type' => 'annulation',
            'reason' => 'Tentative sur un autre groupe.',
        ])->assertStatus(403);

        $this->assertDatabaseCount('schedule_requests', 1);
    }

    public function test_teacher_sees_only_own_requests_and_staff_sees_all(): void
    {
        ScheduleRequest::create([
            'teacher_id' => $this->teacher->id,
            'group_id' => $this->group->id,
            'session_date' => '2026-12-20',
            'type' => 'annulation',
            'reason' => 'Rendez-vous.',
            'status' => 'en_attente',
        ]);

        ScheduleRequest::create([
            'teacher_id' => $this->otherTeacher->id,
            'group_id' => $this->otherGroup->id,
            'session_date' => '2026-12-21',
            'type' => 'remplacement',
            'reason' => 'Formation.',
            'status' => 'en_attente',
        ]);

        Sanctum::actingAs($this->teacherUser);
        $this->getJson('/api/schedule-requests')
            ->assertStatus(200)
            ->assertJsonCount(1, 'requests');

        foreach ([$this->director, $this->secretary] as $staff) {
            Sanctum::actingAs($staff);
            $this->getJson('/api/schedule-requests')
                ->assertStatus(200)
                ->assertJsonCount(2, 'requests');
        }
    }

    public function test_only_director_and_secretary_can_decide_and_log_decision(): void
    {
        $req1 = ScheduleRequest::create([
            'teacher_id' => $this->teacher->id,
            'group_id' => $this->group->id,
            'session_date' => '2026-12-20',
            'type' => 'report',
            'reason' => 'Empêchement personnel.',
            'status' => 'en_attente',
        ]);

        $req2 = ScheduleRequest::create([
            'teacher_id' => $this->teacher->id,
            'group_id' => $this->group->id,
            'session_date' => '2026-12-22',
            'type' => 'annulation',
            'reason' => 'Déplacement.',
            'status' => 'en_attente',
        ]);

        // Un enseignant ne peut jamais décider
        Sanctum::actingAs($this->teacherUser);
        $this->patchJson("/api/schedule-requests/{$req1->id}", ['status' => 'acceptée'])
            ->assertStatus(403);

        // Directeur accepte -> journalisé
        Sanctum::actingAs($this->director);
        $this->patchJson("/api/schedule-requests/{$req1->id}", ['status' => 'acceptée'])
            ->assertStatus(200)
            ->assertJsonPath('request.status', 'acceptée')
            ->assertJsonPath('request.decided_by', $this->director->id);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->director->id,
            'action' => 'schedule_request_decided',
        ]);

        // Une demande déjà décidée ne peut plus être modifiée
        $this->patchJson("/api/schedule-requests/{$req1->id}", ['status' => 'refusée'])
            ->assertStatus(409);

        // Enseignant ne peut toujours pas modifier une demande décidée
        Sanctum::actingAs($this->teacherUser);
        $this->patchJson("/api/schedule-requests/{$req1->id}", ['status' => 'refusée'])
            ->assertStatus(403);

        // Secrétaire refuse -> journalisé
        Sanctum::actingAs($this->secretary);
        $this->patchJson("/api/schedule-requests/{$req2->id}", ['status' => 'refusée'])
            ->assertStatus(200)
            ->assertJsonPath('request.status', 'refusée')
            ->assertJsonPath('request.decided_by', $this->secretary->id);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->secretary->id,
            'action' => 'schedule_request_decided',
        ]);
    }

    public function test_validation_rejects_invalid_type_and_long_or_html_reason(): void
    {
        Sanctum::actingAs($this->teacherUser);

        $this->postJson('/api/schedule-requests', [
            'group_id' => $this->group->id,
            'session_date' => '2026-12-20',
            'type' => 'inconnu',
            'reason' => 'Motif valide.',
        ])->assertStatus(422);

        $this->postJson('/api/schedule-requests', [
            'group_id' => $this->group->id,
            'session_date' => '2026-12-20',
            'type' => 'report',
            'reason' => str_repeat('x', 301),
        ])->assertStatus(422);

        $this->postJson('/api/schedule-requests', [
            'group_id' => $this->group->id,
            'session_date' => '2026-12-20',
            'type' => 'report',
            'reason' => '<b>Motif</b>',
        ])->assertStatus(422);
    }
}
