<?php

namespace Tests\Feature;

use App\Models\Center;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CenterIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function makeCenter(string $name, string $slug, bool $isActive = true): Center
    {
        return Center::create([
            'name' => $name,
            'slug' => $slug,
            'city' => 'Tunis',
            'address' => '12 Rue Exemple',
            'phone' => '+216 71 000 000',
            'is_active' => $isActive,
        ]);
    }

    private function makeDirector(Center $center, string $email, string $password = 'StrongPass!234'): User
    {
        return User::create([
            'center_id' => $center->id,
            'name' => 'Directeur ' . $center->name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'director',
            'is_active' => true,
        ]);
    }

    public function test_director_cannot_read_update_or_delete_other_center_students_or_payments(): void
    {
        $centerA = $this->makeCenter('Centre A', 'centre-a');
        $centerB = $this->makeCenter('Centre B', 'centre-b');

        $directorA = $this->makeDirector($centerA, 'director.a@gmail.com');

        $studentA = Student::create([
            'center_id' => $centerA->id,
            'name' => 'Eleve A',
            'level' => '6ème',
            'phone' => '20000001',
            'status' => 'active',
        ]);

        $studentB = Student::create([
            'center_id' => $centerB->id,
            'name' => 'Eleve B',
            'level' => '5ème',
            'phone' => '20000002',
            'status' => 'active',
        ]);

        $paymentA = Payment::create([
            'center_id' => $centerA->id,
            'student_id' => $studentA->id,
            'student_name' => $studentA->name,
            'type' => 'student',
            'amount' => 120,
            'month' => '2026-12',
            'date' => '2026-12-20',
            'status' => 'paid',
        ]);

        $paymentB = Payment::create([
            'center_id' => $centerB->id,
            'student_id' => $studentB->id,
            'student_name' => $studentB->name,
            'type' => 'student',
            'amount' => 250,
            'month' => '2026-12',
            'date' => '2026-12-20',
            'status' => 'paid',
        ]);

        Sanctum::actingAs($directorA);

        // Students: list only shows Center A
        $this->getJson('/api/students')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Eleve A'])
            ->assertJsonMissing(['name' => 'Eleve B']);

        // Students: cannot show, update, or delete Center B student
        $this->getJson("/api/students/{$studentB->id}")->assertStatus(404);
        $this->putJson("/api/students/{$studentB->id}", ['name' => 'Hacked'])->assertStatus(404);
        $this->deleteJson("/api/students/{$studentB->id}")->assertStatus(404);

        // Payments: list only shows Center A
        $this->getJson('/api/payments')
            ->assertOk()
            ->assertJsonFragment(['id' => $paymentA->id])
            ->assertJsonMissing(['id' => $paymentB->id]);

        // Payments: cannot show, update, or delete Center B payment
        $this->getJson("/api/payments/{$paymentB->id}")->assertStatus(404);
        $this->putJson("/api/payments/{$paymentB->id}", ['amount' => 999])->assertStatus(404);
        $this->deleteJson("/api/payments/{$paymentB->id}")->assertStatus(404);

        // Confirm Center B records remain intact
        $this->assertDatabaseHas('students', [
            'id' => $studentB->id,
            'name' => 'Eleve B',
            'deleted_at' => null,
        ]);
        $this->assertDatabaseHas('payments', [
            'id' => $paymentB->id,
            'amount' => 250,
            'deleted_at' => null,
        ]);
    }

    public function test_suspended_center_blocks_director_login(): void
    {
        $suspended = $this->makeCenter('Centre Suspendu', 'centre-suspendu', false);
        $this->makeDirector($suspended, 'suspended.dir@gmail.com', 'StrongPass!234');

        $response = $this->postJson('/api/login', [
            'email' => 'suspended.dir@gmail.com',
            'password' => 'StrongPass!234',
        ]);

        $response->assertStatus(403)
            ->assertJsonFragment([
                'message' => 'Centre suspendu. Veuillez contacter le support technique.',
            ]);
    }

    public function test_login_and_auth_me_return_center_info(): void
    {
        $center = $this->makeCenter('Centre Excellence', 'centre-excellence', true);
        $director = $this->makeDirector($center, 'excel.dir@gmail.com', 'StrongPass!234');

        $loginRes = $this->postJson('/api/login', [
            'email' => 'excel.dir@gmail.com',
            'password' => 'StrongPass!234',
        ]);

        $loginRes->assertOk()
            ->assertJsonPath('center.name', 'Centre Excellence')
            ->assertJsonPath('user.center.name', 'Centre Excellence');

        Sanctum::actingAs($director);

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('center.name', 'Centre Excellence')
            ->assertJsonPath('center.phone', '+216 71 000 000')
            ->assertJsonPath('center.address', '12 Rue Exemple');
    }

    public function test_developer_can_create_list_and_toggle_center(): void
    {
        $dev = User::create([
            'center_id' => null,
            'name' => 'Dev Support',
            'email' => 'dev.centers@gmail.com',
            'password' => Hash::make('StrongDevPass!234'),
            'role' => 'developer',
            'permissions' => [],
            'is_active' => true,
        ]);

        Sanctum::actingAs($dev);

        $createRes = $this->postJson('/api/dev/centers', [
            'name' => 'Centre Horizon',
            'city' => 'Sfax',
            'phone' => '+216 74 123 456',
            'address' => 'Avenue de la Liberté',
            'director_name' => 'Karim Mansouri',
            'director_email' => 'karim.horizon@gmail.com',
            'director_phone' => '+216 98 111 222',
            'director_password' => 'InitialPass!234',
        ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('center.name', 'Centre Horizon')
            ->assertJsonPath('director.email', 'karim.horizon@gmail.com')
            ->assertJsonPath('director.role', 'director');

        $centerId = $createRes->json('center.id');

        $this->getJson('/api/dev/centers')
            ->assertOk()
            ->assertJsonFragment([
                'name' => 'Centre Horizon',
                'city' => 'Sfax',
                'users_count' => 1,
            ]);

        $this->patchJson("/api/dev/centers/{$centerId}", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('center.is_active', false);

        $this->assertDatabaseHas('centers', [
            'id' => $centerId,
            'is_active' => false,
        ]);
    }
}
