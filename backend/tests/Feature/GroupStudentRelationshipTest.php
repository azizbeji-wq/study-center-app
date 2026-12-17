<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\Pricing;
use App\Models\Student;
use App\Models\StudentSubjectEnrollment;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupStudentRelationshipTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Group $group;
    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        // Créer un utilisateur autorisé
        $this->user = User::create([
            'name' => 'Secrétaire Admin',
            'email' => 'secretary@studycenter.com',
            'password' => bcrypt('secret123'),
            'role' => 'secretary',
            'is_active' => true,
        ]);

        // Créer un groupe
        $this->group = Group::create([
            'name' => 'Groupe Bac Sciences A',
            'level' => 'Baccalauréat',
            'max_capacity' => 12,
        ]);

        // Créer un élève
        $this->student = Student::create([
            'name' => 'Yasmine Ben Salem',
            'level' => 'Baccalauréat',
            'phone' => '+216 98 123 456',
            'status' => 'active',
        ]);
    }

    /**
     * Teste les relations Eloquent belongsToMany dans les deux sens (Student <-> Group).
     */
    public function test_eloquent_belongs_to_many_relationships(): void
    {
        // 1. Attacher via Eloquent
        $this->group->students()->attach($this->student->id);

        // 2. Vérifier depuis le modèle Group
        $this->assertTrue($this->group->students->contains($this->student));
        $this->assertEquals(1, $this->group->students()->count());

        // 3. Vérifier depuis le modèle Student
        $this->assertTrue($this->student->groups->contains($this->group));
        $this->assertEquals(1, $this->student->groups()->count());
    }

    /**
     * Teste la méthode attachStudent du contrôleur avec succès.
     */
    public function test_attach_student_controller_method_attaches_student(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson("/api/groups/{$this->group->id}/students", [
                'student_id' => $this->student->id,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'group' => [
                'id' => $this->group->id,
                'students_count' => 1,
            ],
            'student' => [
                'id' => $this->student->id,
                'name' => 'Yasmine Ben Salem',
            ],
        ]);

        // Vérifier l'insertion dans la table pivot group_student
        $this->assertDatabaseHas('group_student', [
            'group_id' => $this->group->id,
            'student_id' => $this->student->id,
        ]);
    }

    /**
     * Teste la validation : rejet si student_id est manquant ou inexistant.
     */
    public function test_attach_student_validates_student_id(): void
    {
        // student_id manquant
        $resMissing = $this->actingAs($this->user)
            ->postJson("/api/groups/{$this->group->id}/students", []);

        $resMissing->assertStatus(422);
        $resMissing->assertJsonValidationErrors(['student_id']);

        // student_id inexistant
        $resNotFound = $this->actingAs($this->user)
            ->postJson("/api/groups/{$this->group->id}/students", [
                'student_id' => 999999,
            ]);

        $resNotFound->assertStatus(422);
        $resNotFound->assertJsonValidationErrors(['student_id']);
    }

    /**
     * Teste la prévention des doublons : refuser d'attacher un élève déjà présent dans le groupe.
     */
    public function test_attach_student_prevents_duplicate_attachment(): void
    {
        // 1. Premier attachement réussi
        $this->group->students()->attach($this->student->id);

        // 2. Deuxième tentative d'attachement du même élève
        $response = $this->actingAs($this->user)
            ->postJson("/api/groups/{$this->group->id}/students", [
                'student_id' => $this->student->id,
            ]);

        // Réponse 409 Conflict avec statut warning
        $response->assertStatus(409);
        $response->assertJson([
            'status' => 'warning',
            'message' => "L'élève {$this->student->name} est déjà inscrit dans le groupe {$this->group->name}.",
        ]);

        // Vérifier qu'il n'y a qu'une seule ligne dans la table pivot
        $this->assertDatabaseCount('group_student', 1);
    }

    /**
     * Teste qu'un enseignant peut créer son propre groupe via POST /api/groups
     * avec assignation automatique de teacher_id = auth()->id().
     */
    public function test_teacher_can_create_group_with_auto_assigned_teacher_id(): void
    {
        $teacherUser = User::create([
            'name' => 'Professeur Mohamed',
            'email' => 'teacher.mohamed@studycenter.com',
            'password' => bcrypt('password123'),
            'role' => 'teacher',
            'is_active' => true,
        ]);

        $payload = [
            'name' => 'Groupe Terminale Math A',
            'level' => 'Baccalauréat',
            'subject' => 'Mathématiques',
            'max_capacity' => 15,
        ];

        $response = $this->actingAs($teacherUser)
            ->postJson('/api/groups', $payload);

        $response->assertStatus(201);
        $response->assertJson([
            'name' => 'Groupe Terminale Math A',
            'level' => 'Baccalauréat',
            'subject' => 'Mathématiques',
            'teacher_id' => $teacherUser->id,
        ]);

        $this->assertDatabaseHas('groups', [
            'name' => 'Groupe Terminale Math A',
            'level' => 'Baccalauréat',
            'subject' => 'Mathématiques',
            'teacher_id' => $teacherUser->id,
        ]);
    }

    /**
     * Teste que le groupe créé apparaît bien dans le portail enseignant /api/teacher/groups.
     */
    public function test_teacher_can_fetch_groups_including_newly_created(): void
    {
        $teacherUser = User::create([
            'name' => 'Professeur Mohamed',
            'email' => 'teacher.mohamed2@studycenter.com',
            'password' => bcrypt('password123'),
            'role' => 'teacher',
            'is_active' => true,
        ]);

        \App\Models\Teacher::create([
            'user_id' => $teacherUser->id,
            'name' => 'Professeur Mohamed',
            'subject' => 'Mathématiques',
            'phone' => '+216 20 000 000',
            'email' => 'teacher.mohamed2@studycenter.com',
        ]);

        $this->actingAs($teacherUser)
            ->postJson('/api/groups', [
                'name' => 'Groupe Pilote',
                'level' => 'Baccalauréat',
                'subject' => 'Mathématiques',
            ])->assertStatus(201);

        $response = $this->actingAs($teacherUser)
            ->getJson('/api/teacher/groups');

        $response->assertStatus(200);
        $groups = $response->json();
        $this->assertNotEmpty($groups);
        $this->assertEquals('Groupe Pilote', $groups[0]['group_name']);
    }

    /**
     * Quand la secrétaire ajoute un élève à un groupe, l'application crée automatiquement
     * l'inscription avec la matière du groupe, l'enseignant du groupe et le tarif par défaut de la matière.
     */
    public function test_attach_student_creates_enrollment_with_subject_teacher_and_default_price(): void
    {
        $subject = Subject::create([
            'name' => 'Mathématiques',
            'slug' => 'mathematiques',
            'color' => '#4F3F7A',
            'default_price_per_session' => 22.50,
            'is_active' => true,
        ]);

        $teacher = Teacher::factory()->create(['name' => 'Prof. Karim']);

        $group = Group::create([
            'name' => 'Bac Math G1',
            'level' => 'Baccalauréat',
            'subject' => 'Mathématiques',
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'max_capacity' => 15,
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/groups/{$group->id}/students", [
                'student_id' => $this->student->id,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'enrollment_created' => true,
                'enrollment' => [
                    'subject_name' => 'Mathématiques',
                    'subject_id' => $subject->id,
                    'teacher_id' => $teacher->id,
                    'group_name' => 'Bac Math G1',
                    'sessions_per_month' => Pricing::SESSIONS_PER_MONTH,
                    'price_per_session' => 22.5,
                    'price_per_month' => 90.0,
                ],
            ]);

        $this->assertDatabaseHas('student_subject_enrollments', [
            'student_id' => $this->student->id,
            'subject_name' => 'Mathématiques',
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'group_name' => 'Bac Math G1',
            'sessions_per_month' => 4,
            'price_per_session' => 22.50,
            'price_per_month' => 90.00,
        ]);
    }

    /**
     * Si la matière n'a pas de tarif spécifique défini, le tarif global par défaut (Pricing::DEFAULT_SESSION_PRICE) est utilisé.
     */
    public function test_attach_student_falls_back_to_global_default_session_price(): void
    {
        $subject = Subject::create([
            'name' => 'Physique',
            'slug' => 'physique',
            'color' => '#3B82F6',
            'default_price_per_session' => null,
            'is_active' => true,
        ]);

        $teacher = Teacher::factory()->create(['salary_per_lesson' => 40.00]);

        $group = Group::create([
            'name' => 'Bac Sc P1',
            'level' => 'Baccalauréat',
            'subject' => 'Physique',
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/groups/{$group->id}/students", [
                'student_id' => $this->student->id,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'enrollment_created' => true,
                'enrollment' => [
                    'subject_name' => 'Physique',
                    'teacher_id' => $teacher->id,
                    'price_per_session' => Pricing::DEFAULT_SESSION_PRICE,
                    'price_per_month' => Pricing::DEFAULT_SESSION_PRICE * Pricing::SESSIONS_PER_MONTH,
                ],
            ]);
    }

    /**
     * Ne pas écraser un tarif personnalisé si l'élève est déjà inscrit chez le même enseignant pour la même matière.
     */
    public function test_attach_student_preserves_existing_custom_enrollment(): void
    {
        $subject = Subject::create([
            'name' => 'SVT',
            'slug' => 'svt',
            'color' => '#10B981',
            'default_price_per_session' => 18.00,
            'is_active' => true,
        ]);

        $teacher = Teacher::factory()->create();

        StudentSubjectEnrollment::create([
            'student_id' => $this->student->id,
            'subject_name' => 'SVT',
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'sessions_per_month' => 4,
            'price_per_session' => 30.00,
            'price_per_month' => 120.00,
        ]);

        $group = Group::create([
            'name' => 'Groupe SVT 1',
            'level' => 'Baccalauréat',
            'subject' => 'SVT',
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/groups/{$group->id}/students", [
                'student_id' => $this->student->id,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'enrollment_created' => false,
            ]);

        $this->assertDatabaseCount('student_subject_enrollments', 1);
        $this->assertDatabaseHas('student_subject_enrollments', [
            'student_id' => $this->student->id,
            'teacher_id' => $teacher->id,
            'subject_name' => 'SVT',
            'group_name' => 'Groupe SVT 1',
            'price_per_session' => 30.00,
            'price_per_month' => 120.00,
        ]);
    }

    /**
     * Création d'élève avec affectation directe à un groupe existant : crée aussi l'inscription automatiquement.
     */
    public function test_creating_student_with_group_name_auto_creates_enrollment(): void
    {
        $subject = Subject::create([
            'name' => 'Anglais',
            'slug' => 'anglais',
            'color' => '#F59E0B',
            'default_price_per_session' => 20.00,
            'is_active' => true,
        ]);
        $teacher = Teacher::factory()->create();

        $group = Group::create([
            'name' => 'Bac Anglais A',
            'level' => 'Baccalauréat',
            'subject' => 'Anglais',
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
        ]);

        $response = $this->actingAs($this->user)
            ->postJson('/api/students', [
                'name' => 'Amine Gharbi',
                'level' => 'Baccalauréat',
                'group_name' => $group->name,
                'phone' => '+216 22 111 333',
            ]);

        $response->assertStatus(201);
        $studentId = $response->json('id');

        $this->assertDatabaseHas('group_student', [
            'group_id' => $group->id,
            'student_id' => $studentId,
        ]);

        $this->assertDatabaseHas('student_subject_enrollments', [
            'student_id' => $studentId,
            'subject_name' => 'Anglais',
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'group_name' => 'Bac Anglais A',
            'price_per_session' => 20.00,
            'price_per_month' => 80.00,
        ]);
    }
}

