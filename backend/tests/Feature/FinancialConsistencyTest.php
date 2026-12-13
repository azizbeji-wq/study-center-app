<?php

namespace Tests\Feature;

use App\Models\DaycareChild;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FinancialConsistencyTest extends TestCase
{
    use RefreshDatabase;

    private User $director;

    protected function setUp(): void
    {
        parent::setUp();
        $this->director = User::factory()->create(['role' => 'director', 'is_active' => true]);
    }

    public function test_dashboard_and_accounting_share_same_default_period_revenue(): void
    {
        $student = Student::factory()->create(['status' => 'active']);

        // Paiement dans la période par défaut (12 derniers mois)
        Payment::create([
            'student_id' => $student->id,
            'student_name' => $student->name,
            'subject' => 'Mathématiques',
            'amount' => 820,
            'date' => now()->subDays(5)->toDateString(),
            'month' => now()->format('Y-m'),
            'status' => 'paid',
            'method' => 'cash',
        ]);

        // Paiement ancien hors période de 12 mois
        Payment::create([
            'student_id' => $student->id,
            'student_name' => $student->name,
            'subject' => 'Mathématiques',
            'amount' => 300,
            'date' => now()->subYears(2)->toDateString(),
            'month' => now()->subYears(2)->format('Y-m'),
            'status' => 'paid',
            'method' => 'cash',
        ]);

        Sanctum::actingAs($this->director);

        $statsRev = (float) $this->getJson('/api/stats')
            ->assertStatus(200)
            ->json('stats.totalRevenue');

        $accountingResp = $this->getJson('/api/accounting/summary')
            ->assertStatus(200)
            ->json();

        $accountingRev = (float) (
            $accountingResp['kpis']['totalRevenue']
            ?? $accountingResp['kpis']['total_revenue']
            ?? $accountingResp['summary']['total_revenue']
            ?? 0
        );

        $this->assertEquals(820.0, $statsRev);
        $this->assertEquals($statsRev, $accountingRev);
    }

    public function test_daycare_with_unset_fee_is_excluded_from_unpaid_totals(): void
    {
        DaycareChild::create([
            'name' => 'Ines Test',
            'age' => 4,
            'parent_name' => 'Parent Test',
            'phone' => '22000111',
            'schedule' => 'Temps plein',
            'monthly_fee' => 0,
            'start_date' => now()->subMonths(3)->toDateString(),
        ]);

        Sanctum::actingAs($this->director);

        $res = $this->getJson('/api/payment-dues')->assertStatus(200);
        $res->assertJsonPath('totals.pending', 0)
            ->assertJsonPath('totals.overdue', 0)
            ->assertJsonPath('totals.pendingCount', 0)
            ->assertJsonPath('totals.overdueCount', 0)
            ->assertJsonPath('totals.unsetFeeCount', 1)
            ->assertJsonPath('daycare.0.status', 'fee_unset')
            ->assertJsonPath('daycare.0.feeSource', 'unset');
    }
}
