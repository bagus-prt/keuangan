<?php

namespace Tests\Feature;

use App\Models\ApprovalHistory;
use App\Models\Disbursement;
use App\Models\PaymentRequest;
use App\Models\Project;
use App\Models\Region;
use App\Models\RequestType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_dashboard_contains_real_operational_counts(): void
    {
        $administrator = $this->createUserWithRole('Administrator Sistem');
        $pm = $this->createUserWithRole('PM');

        $this->createRequest($pm, 'submitted');

        $this->actingAs($administrator)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Dashboard')
                ->where('role', 'Administrator Sistem')
                ->where('stats.0.label', 'Total Pengguna Aktif')
                ->where('stats.1.label', 'Total Pengajuan')
                ->has('tableRows'));
    }

    public function test_pm_dashboard_only_uses_the_pm_own_requests(): void
    {
        $pm = $this->createUserWithRole('PM');
        $otherPm = $this->createUserWithRole('PM');

        $this->createRequest($pm, 'submitted');
        $this->createRequest($otherPm, 'completed');

        $this->actingAs($pm)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Dashboard')
                ->where('role', 'PM')
                ->where('stats.0.value', '1')
                ->missing('disbursementChart')
                ->has('tableRows', 1));
    }

    public function test_administrator_dashboard_groups_transfers_and_limits_recent_items(): void
    {
        $this->travelTo(now()->startOfMonth()->addDays(10));

        $administrator = $this->createUserWithRole('Administrator Sistem');
        $pm = $this->createUserWithRole('PM');

        for ($index = 0; $index < 5; $index++) {
            $request = $this->createRequest($pm, 'submitted');

            ApprovalHistory::query()->create([
                'payment_request_id' => $request->id,
                'approver_id' => $administrator->id,
                'stage' => 'admin_finance',
                'action' => 'approved',
                'cycle_number' => 1,
                'acted_at' => now()->subDays($index),
            ]);
        }

        foreach ([[0, 1250.25], [0, 250.50], [2, 900], [3, 2000]] as [$monthsAgo, $amount]) {
            $request = $this->createRequest($pm, 'completed');

            Disbursement::query()->create([
                'payment_request_id' => $request->id,
                'recorded_by' => $administrator->id,
                'transferred_amount' => $amount,
                'transferred_at' => now()->subMonths($monthsAgo),
                'proof_file' => 'proof.pdf',
            ]);
        }

        $this->actingAs($administrator)
            ->get('/dashboard?period=3months')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('disbursementChart.labels', 3)
                ->where('disbursementChart.series.0.values', [900, 0, 1500.75])
                ->has('activities', 3)
                ->has('tableRows', 4));
    }

    public function test_dashboard_period_filter_accepts_supported_periods(): void
    {
        $administrator = $this->createUserWithRole('Administrator Sistem');

        $this->actingAs($administrator)
            ->get('/dashboard?period=3months')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('period', '3months'));
    }

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::query()->firstOrCreate(['name' => $roleName]);

        return User::query()->create([
            'role_id' => $role->id,
            'name' => $roleName.' Pengguna',
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'is_active' => true,
        ]);
    }

    private function createRequest(User $pm, string $status): PaymentRequest
    {
        $region = Region::query()->firstOrCreate(['name' => 'Pontianak']);
        $project = Project::query()->firstOrCreate(['name' => 'ZTE MYREPH']);
        $requestType = RequestType::query()->firstOrCreate(['name' => 'Operasional Tim']);

        return PaymentRequest::query()->create([
            'request_number' => 'MRG-'.fake()->unique()->numerify('########'),
            'user_id' => $pm->id,
            'region_id' => $region->id,
            'project_id' => $project->id,
            'request_type_id' => $requestType->id,
            'amount' => 1250000,
            'recipient_name' => 'Penerima Uji',
            'bank_name' => 'Bank Uji',
            'account_number' => '1234567890',
            'activity_description' => 'Pengujian dashboard',
            'status' => $status,
            'current_stage' => $status === 'submitted' ? 'admin_finance' : null,
            'submission_cycle' => 1,
            'submitted_at' => now(),
        ]);
    }
}
