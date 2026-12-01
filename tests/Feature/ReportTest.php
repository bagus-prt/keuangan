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

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_an_active_system_administrator_can_use_each_report_endpoint(): void
    {
        foreach (['/reports', '/reports/preview', '/reports/download'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }

        foreach (['PM', 'Admin Finance', 'PM Office', 'Head Admin Finance', 'Owner'] as $role) {
            $this->actingAs($this->userWithRole($role));

            foreach (['/reports', '/reports/preview', '/reports/download'] as $path) {
                $this->get($path)->assertForbidden();
            }
        }

        $this->actingAs($this->userWithRole('Administrator Sistem'))->get('/reports')->assertOk();
    }

    public function test_request_reports_apply_combined_filters_and_aggregate_each_request_once(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 15));
        $administrator = $this->userWithRole('Administrator Sistem');
        $owner = $this->userWithRole('Owner');
        $pm = $this->userWithRole('PM');
        $otherPm = $this->userWithRole('PM');
        $completed = $this->payment($pm, ['status' => 'completed', 'amount' => 100.25, 'submission_cycle' => 2]);
        $this->decision($completed, $owner, 'approved', 1, '2026-02-02');
        $this->decision($completed, $owner, 'approved', 2, '2026-03-02');
        $this->decision($completed, $owner, 'approved', 2, '2026-03-03');
        $this->transfer($completed, $administrator, 30.25, '2026-03-04');
        $this->transfer($completed, $administrator, 60, '2026-03-05');
        $regional = Region::query()->create(['name' => 'Regional Lain']);
        $this->payment($pm, ['region_id' => $regional->id, 'amount' => 22]);
        $this->payment($pm, ['status' => 'draft', 'amount' => 500]);
        $this->payment($otherPm, ['amount' => 600]);
        $this->payment($pm, ['submitted_at' => '2026-01-20', 'amount' => 700]);
        $otherProject = Project::query()->create(['name' => 'Proyek Lain']);
        $this->payment($pm, ['project_id' => $otherProject->id, 'amount' => 800]);
        $otherType = RequestType::query()->create(['name' => 'Jenis Lain']);
        $this->payment($pm, ['request_type_id' => $otherType->id, 'amount' => 900]);

        $filters = [
            'period' => 'previous', 'region' => $completed->region_id, 'project' => $completed->project_id,
            'request_type' => $completed->request_type_id, 'pm' => $pm->id, 'status' => 'completed',
        ];

        $this->actingAs($administrator)->get($this->url('requests', array_diff_key($filters, ['status' => true])))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('results.data', 1)
                ->where('totals.submitted', 100.25)
                ->missing('results.data.0.id')
                ->missing('results.data.0.number'));

        $this->get($this->url('types', $filters))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('results.data', 1)->where('totals.count', 1)
                ->where('totals.submitted', 100.25)->where('totals.approved', 100.25)
                ->where('totals.transferred', 90.25));

        $this->get($this->url('pm', ['period' => 'previous', 'pm' => $pm->id, 'project' => $completed->project_id, 'request_type' => $completed->request_type_id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('results.data', 2)->where('totals.count', 2)->where('totals.submitted', 122.25));
    }

    public function test_approval_and_transfer_reports_use_event_dates_and_keep_prior_decisions(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 15));
        $administrator = $this->userWithRole('Administrator Sistem');
        $owner = $this->userWithRole('Owner');
        $payment = $this->payment($this->userWithRole('PM'), ['status' => 'completed', 'submission_cycle' => 2]);
        $this->decision($payment, $owner, 'returned', 1, '2026-03-01');
        $this->decision($payment, $owner, 'approved', 2, '2026-03-05');
        $this->transfer($payment, $administrator, 75, '2026-03-09');
        $this->payment($payment->user, ['status' => 'approved']);

        $this->actingAs($administrator)->get($this->url('approvals', ['stage' => 'owner', 'reviewer' => $owner->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('results.data', 2)->where('results.data.1.cycle', 1)
                ->where('results.data.1.decision', 'Dikembalikan')
                ->where('results.data.1.number', $payment->request_number)
                ->missing('results.data.1.signature_path'));

        $this->get($this->url('approvals', ['decision' => 'approved']))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('results.data', 1)->where('results.data.0.cycle', 2));

        $this->get($this->url('disbursements'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('results.data', 1)->where('totals.transferred', 75)->missing('results.data.0.proof_file'));
    }

    public function test_financial_summary_uses_independent_event_dates_and_only_current_owner_approval(): void
    {
        $this->travelTo(now()->setDate(2026, 4, 15));
        $administrator = $this->userWithRole('Administrator Sistem');
        $owner = $this->userWithRole('Owner');
        $pm = $this->userWithRole('PM');
        $payment = $this->payment($pm, ['status' => 'completed', 'amount' => 150, 'submission_cycle' => 2]);
        $this->decision($payment, $owner, 'approved', 1, '2026-02-20');
        $this->decision($payment, $owner, 'approved', 2, '2026-03-03');
        $this->transfer($payment, $administrator, 125, '2026-04-04');
        $pending = $this->payment($pm, ['status' => 'submitted', 'amount' => 90, 'submission_cycle' => 2]);
        $this->decision($pending, $owner, 'approved', 1, '2026-03-10');

        $this->actingAs($administrator)->get($this->url('summary', ['period' => '3months']))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('results.data', 3)
                ->where('results.data.0.submitted', 240)->where('results.data.0.approved', 0)
                ->where('results.data.1.approved', 150)->where('results.data.1.submitted', 0)
                ->where('results.data.2.transferred', 125)->where('totals.count', 2));

        foreach (['day' => '03 Mar 2026', 'year' => '2026'] as $group => $label) {
            $this->get($this->url('summary', ['period' => 'previous', 'group' => $group]))
                ->assertInertia(fn (AssertableInertia $page) => $page->has('results.data', 1)
                    ->where('results.data.0.period', $label)->where('totals.approved', 150));
        }
    }

    public function test_invalid_filters_are_rejected_and_valid_empty_ranges_return_zero(): void
    {
        $this->actingAs($this->userWithRole('Administrator Sistem'));

        $this->getJson($this->url('requests', ['period' => 'custom', 'start' => '2026-04-10', 'end' => '2026-04-01', 'region' => 99999]))
            ->assertUnprocessable()->assertJsonValidationErrors(['end', 'region']);
        $this->getJson($this->url('unknown'))->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->getJson($this->url('summary', ['group' => 'weekly']))->assertUnprocessable()->assertJsonValidationErrors('group');
        $this->get($this->url('requests', ['period' => 'custom', 'start' => '2020-01-01', 'end' => '2020-01-02']))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('results.data', 0)->where('totals.submitted', 0));
    }

    public function test_pdf_preview_and_download_include_all_filtered_pages_and_logo(): void
    {
        $this->travelTo(now()->setDate(2026, 2, 15));
        $administrator = $this->userWithRole('Administrator Sistem');
        $pm = $this->userWithRole('PM');
        for ($index = 0; $index < 45; $index++) {
            $this->payment($pm);
        }
        $otherPm = $this->userWithRole('PM');
        $this->payment($otherPm);

        $this->actingAs($administrator)->get($this->url('requests', ['pm' => $pm->id, 'page' => 2]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('results.total', 45)->where('results.current_page', 2)->has('results.data', 20)
                ->where('totals.submitted', 4500));

        foreach (['preview' => 'inline', 'download' => 'attachment'] as $endpoint => $disposition) {
            $response = $this->get("/reports/{$endpoint}?type=requests&period=month&pm={$pm->id}&page=2")
                ->assertOk()->assertHeader('Content-Type', 'application/pdf')
                ->assertHeader('Content-Disposition', $disposition.'; filename="laporan-requests-2026-02-15.pdf"');
            $pdf = $response->getContent();
            $this->assertStringStartsWith('%PDF-', $pdf);
            $this->assertStringContainsString('/Subtype /Image', $pdf);
            $this->assertSame(1, preg_match('/\/Type\s*\/Pages\b.*?\/Count\s+(\d+)/s', $pdf, $matches));
            $this->assertGreaterThan(1, (int) $matches[1]);
        }

        $this->get("/reports/preview?type=requests&period=month&pm={$otherPm->id}")
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    private function url(string $type, array $filters = []): string
    {
        return '/reports?'.http_build_query(['type' => $type] + $filters);
    }

    private function userWithRole(string $name): User
    {
        return User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => $name])->id, 'is_active' => true]);
    }

    private function payment(User $pm, array $attributes = []): PaymentRequest
    {
        return PaymentRequest::query()->create($attributes + [
            'request_number' => 'REPORT-'.fake()->unique()->numerify('########'),
            'user_id' => $pm->id,
            'region_id' => Region::query()->firstOrCreate(['name' => 'Regional Uji'])->id,
            'project_id' => Project::query()->firstOrCreate(['name' => 'Proyek Uji'])->id,
            'request_type_id' => RequestType::query()->firstOrCreate(['name' => 'Operasional Uji'])->id,
            'amount' => 100,
            'recipient_name' => 'Penerima Uji',
            'bank_name' => 'Bank Uji',
            'account_number' => '123456789',
            'activity_description' => 'Pengujian laporan',
            'status' => 'submitted',
            'submission_cycle' => 1,
            'submitted_at' => '2026-02-12 15:20:00',
        ]);
    }

    private function decision(PaymentRequest $payment, User $owner, string $action, int $cycle, string $date): void
    {
        ApprovalHistory::query()->create([
            'payment_request_id' => $payment->id, 'approver_id' => $owner->id, 'stage' => 'owner',
            'action' => $action, 'cycle_number' => $cycle, 'acted_at' => $date,
        ]);
    }

    private function transfer(PaymentRequest $payment, User $administrator, float $amount, string $date): void
    {
        Disbursement::query()->create([
            'payment_request_id' => $payment->id, 'recorded_by' => $administrator->id,
            'transferred_amount' => $amount, 'transferred_at' => $date, 'proof_file' => 'test.pdf',
        ]);
    }
}