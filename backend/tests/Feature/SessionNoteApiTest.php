<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\SessionNote;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SessionNoteApiTest extends TestCase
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

        $this->teacherUser = User::factory()->create([
            'role' => 'teacher',
            'is_active' => true,
        ]);
        $this->teacher = Teacher::factory()->create([
            'user_id' => $this->teacherUser->id,
        ]);

        $this->otherTeacherUser = User::factory()->create([
            'role' => 'teacher',
            'is_active' => true,
        ]);
        $this->otherTeacher = Teacher::factory()->create([
            'user_id' => $this->otherTeacherUser->id,
        ]);

        $this->director = User::factory()->create([
            'role' => 'director',
            'is_active' => true,
        ]);
        $this->secretary = User::factory()->create([
            'role' => 'secretary',
            'is_active' => true,
        ]);

        $this->group = Group::create([
            'name' => 'Groupe Math Bac',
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

    public function test_unauthenticated_cannot_read_or_write_session_notes(): void
    {
        $this->getJson("/api/session-notes?group_id={$this->group->id}&date=2026-12-13")
            ->assertStatus(401);

        $this->putJson('/api/session-notes', [
            'group_id' => $this->group->id,
            'session_date' => '2026-12-13',
            'summary' => 'Chapitre 1 terminé.',
        ])->assertStatus(401);
    }

    public function test_teacher_can_create_and_update_note_without_duplicate(): void
    {
        Sanctum::actingAs($this->teacherUser);

        $createResponse = $this->putJson('/api/session-notes', [
            'group_id' => $this->group->id,
            'session_date' => '2026-12-13',
            'summary' => '  Fonctions dérivées et exemples.  ',
            'homework' => 'Exercices 1 à 4 page 32.',
        ]);

        $createResponse->assertStatus(200)
            ->assertJsonPath('note.summary', 'Fonctions dérivées et exemples.')
            ->assertJsonPath('note.homework', 'Exercices 1 à 4 page 32.');

        $updateResponse = $this->putJson('/api/session-notes', [
            'group_id' => $this->group->id,
            'session_date' => '2026-12-13',
            'summary' => 'Fonctions dérivées, exercices corrigés.',
            'homework' => 'Réviser pour le contrôle.',
        ]);

        $updateResponse->assertStatus(200)
            ->assertJsonPath('note.summary', 'Fonctions dérivées, exercices corrigés.');

        $this->assertDatabaseCount('session_notes', 1);
        $this->assertDatabaseHas('session_notes', [
            'group_id' => $this->group->id,
            'teacher_id' => $this->teacher->id,
            'summary' => 'Fonctions dérivées, exercices corrigés.',
        ]);
    }

    public function test_teacher_cannot_write_or_read_another_teachers_group(): void
    {
        Sanctum::actingAs($this->otherTeacherUser);

        $this->putJson('/api/session-notes', [
            'group_id' => $this->group->id,
            'session_date' => '2026-12-13',
            'summary' => 'Tentative non autorisée.',
        ])->assertStatus(403);

        $this->getJson("/api/session-notes?group_id={$this->group->id}&date=2026-12-13")
            ->assertStatus(403);

        $this->assertDatabaseCount('session_notes', 0);
    }

    public function test_director_and_secretary_can_read_but_cannot_write(): void
    {
        SessionNote::create([
            'teacher_id' => $this->teacher->id,
            'group_id' => $this->group->id,
            'session_date' => '2026-12-13',
            'summary' => 'Révision générale.',
            'homework' => 'Fiche 2.',
        ]);

        foreach ([$this->director, $this->secretary] as $staff) {
            Sanctum::actingAs($staff);

            $this->getJson("/api/session-notes?group_id={$this->group->id}&date=2026-12-13")
                ->assertStatus(200)
                ->assertJsonPath('note.summary', 'Révision générale.');

            $this->putJson('/api/session-notes', [
                'group_id' => $this->group->id,
                'session_date' => '2026-12-13',
                'summary' => 'Modification refusée.',
            ])->assertStatus(403);
        }
    }

    public function test_validation_rejects_oversized_text_and_html(): void
    {
        Sanctum::actingAs($this->teacherUser);

        $this->putJson('/api/session-notes', [
            'group_id' => $this->group->id,
            'session_date' => '2026-12-13',
            'summary' => str_repeat('a', 1001),
        ])->assertStatus(422);

        $this->putJson('/api/session-notes', [
            'group_id' => $this->group->id,
            'session_date' => '2026-12-13',
            'summary' => 'Résumé valide.',
            'homework' => str_repeat('b', 501),
        ])->assertStatus(422);

        $this->putJson('/api/session-notes', [
            'group_id' => $this->group->id,
            'session_date' => '2026-12-13',
            'summary' => '<script>alert(1)</script>Contenu',
        ])->assertStatus(422);

        $this->putJson('/api/session-notes', [
            'group_id' => $this->group->id,
            'session_date' => '2026-12-13',
            'summary' => 'Résumé valide.',
            'homework' => '<b>Devoir</b>',
        ])->assertStatus(422);
    }
}
