<?php

namespace Tests\Feature;

use App\Models\ApprovalHistory;
use App\Models\PaymentRequest;
use App\Models\Project;
use App\Models\Region;
use App\Models\RequestType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class PaymentRequestApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_approver_signs_and_advances_the_request_in_order(): void
    {
        Storage::fake('local');

        [$paymentRequest, $pm] = $this->createSubmittedRequest();
        $signature = $this->signatureDataUrl();

        $stages = [
            ['Admin Finance', 'admin_finance', 'pm_office'],
            ['PM Office', 'pm_office', 'head_admin_finance'],
            ['Head Admin Finance', 'head_admin_finance', 'owner'],
            ['Owner', 'owner', null],
        ];

        foreach ($stages as [$roleName, $stage, $nextStage]) {
            $approver = $this->createUserWithRole($roleName);

            $this->actingAs($approver)
                ->from(route('payment-requests.show', $paymentRequest))
                ->post(route('payment-requests.decisions.store', $paymentRequest), [
                    'action' => 'approved',
                    'notes' => 'Dokumen telah diperiksa.',
                    'signature' => $signature,
                ])
                ->assertRedirect(route('payment-requests.show', $paymentRequest));

            $history = ApprovalHistory::query()
                ->where('payment_request_id', $paymentRequest->id)
                ->where('stage', $stage)
                ->firstOrFail();

            $this->assertSame($approver->id, $history->approver_id);
            $this->assertSame('approved', $history->action);
            $this->assertSame(1, $history->cycle_number);
            Storage::disk('local')->assertExists($history->signature_path);

            $paymentRequest->refresh();
            $this->assertSame($nextStage === null ? 'approved' : 'submitted', $paymentRequest->status);
            $this->assertSame($nextStage, $paymentRequest->current_stage);
        }

        $this->assertDatabaseCount('approval_histories', 4);

        $firstHistory = ApprovalHistory::query()
            ->where('payment_request_id', $paymentRequest->id)
            ->oldest('id')
            ->firstOrFail();

        $this->actingAs($pm)
            ->get($firstHistory->signature_url)
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
    }

    public function test_only_the_current_approver_sees_decision_controls_on_the_detail_page(): void
    {
        [$paymentRequest] = $this->createSubmittedRequest();

        $this->actingAs($this->createUserWithRole('Admin Finance'))
            ->get(route('payment-requests.show', $paymentRequest))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('PaymentRequests/Show')
                ->where('canDecide', true)
                ->where('currentStageLabel', 'Admin Finance'));

        $this->actingAs($this->createUserWithRole('PM Office'))
            ->get(route('payment-requests.show', $paymentRequest))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('PaymentRequests/Show')
                ->where('canDecide', false)
                ->where('currentStageLabel', 'Admin Finance'));
    }

    public function test_administrator_monitoring_route_shows_non_draft_requests(): void
    {
        [$paymentRequest] = $this->createSubmittedRequest();
        $administrator = $this->createUserWithRole('Administrator Sistem');

        $this->actingAs($administrator)
            ->get(route('approvals.monitor'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('PaymentRequests/Index')
                ->where('currentRole', 'Administrator Sistem')
                ->where('baseUrl', '/approvals')
                ->has('requests.data', 1)
                ->where('requests.data.0.id', $paymentRequest->id));
    }

    public function test_shared_request_list_defaults_to_ten_and_accepts_custom_page_sizes(): void
    {
        [$paymentRequest] = $this->createSubmittedRequest();

        for ($index = 1; $index <= 10; $index++) {
            $copy = $paymentRequest->replicate();
            $copy->request_number = 'MRG-'.fake()->unique()->numerify('########');
            $copy->save();
        }

        $adminFinance = $this->createUserWithRole('Admin Finance');

        $this->actingAs($adminFinance)
            ->get(route('payment-requests.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('PaymentRequests/Index')
                ->where('requests.per_page', 10)
                ->where('requests.last_page', 2));

        $this->actingAs($adminFinance)
            ->get(route('payment-requests.index', ['per_page' => 20]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('PaymentRequests/Index')
                ->where('requests.per_page', 20)
                ->where('requests.last_page', 1)
                ->where('filters.per_page', 20));
    }

    public function test_approval_without_signature_is_rejected_without_changing_the_request(): void
    {
        [$paymentRequest] = $this->createSubmittedRequest();

        $this->actingAs($this->createUserWithRole('Admin Finance'))
            ->from(route('payment-requests.show', $paymentRequest))
            ->post(route('payment-requests.decisions.store', $paymentRequest), [
                'action' => 'approved',
            ])
            ->assertInvalid([
                'signature' => 'Tanda tangan wajib dibuat sebelum persetujuan.',
            ]);

        $paymentRequest->refresh();

        $this->assertSame('submitted', $paymentRequest->status);
        $this->assertSame('admin_finance', $paymentRequest->current_stage);
        $this->assertDatabaseCount('approval_histories', 0);
    }

    public function test_pm_office_cannot_approve_before_admin_finance(): void
    {
        [$paymentRequest] = $this->createSubmittedRequest();

        $this->actingAs($this->createUserWithRole('PM Office'))
            ->post(route('payment-requests.decisions.store', $paymentRequest), [
                'action' => 'approved',
                'signature' => $this->signatureDataUrl(),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('approval_histories', 0);
        $this->assertSame('admin_finance', $paymentRequest->fresh()->current_stage);
    }

    public function test_system_administrator_cannot_make_an_approval_decision(): void
    {
        [$paymentRequest] = $this->createSubmittedRequest();

        $this->actingAs($this->createUserWithRole('Administrator Sistem'))
            ->post(route('payment-requests.decisions.store', $paymentRequest), [
                'action' => 'approved',
                'signature' => $this->signatureDataUrl(),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('approval_histories', 0);
    }

    public function test_return_requires_a_reason_and_resubmission_starts_a_new_cycle(): void
    {
        [$paymentRequest, $pm] = $this->createSubmittedRequest();

        $this->actingAs($this->createUserWithRole('Admin Finance'))
            ->from(route('payment-requests.show', $paymentRequest))
            ->post(route('payment-requests.decisions.store', $paymentRequest), [
                'action' => 'returned',
            ])
            ->assertInvalid([
                'notes' => 'Catatan wajib diisi untuk mengembalikan atau menolak pengajuan.',
            ]);

        $this->actingAs($this->createUserWithRole('Admin Finance'))
            ->from(route('payment-requests.show', $paymentRequest))
            ->post(route('payment-requests.decisions.store', $paymentRequest), [
                'action' => 'returned',
                'notes' => 'Mohon lengkapi dokumen.',
            ])
            ->assertRedirect(route('payment-requests.show', $paymentRequest));

        $this->actingAs($pm)
            ->patch(route('pm.payment-requests.submit', $paymentRequest))
            ->assertRedirect(route('pm.payment-requests.index'));

        $paymentRequest->refresh();

        $this->assertSame('submitted', $paymentRequest->status);
        $this->assertSame('admin_finance', $paymentRequest->current_stage);
        $this->assertSame(2, $paymentRequest->submission_cycle);
        $this->assertDatabaseCount('approval_histories', 1);
        $this->assertDatabaseHas('approval_histories', [
            'payment_request_id' => $paymentRequest->id,
            'action' => 'returned',
            'cycle_number' => 1,
        ]);
    }

    private function createSubmittedRequest(): array
    {
        $pm = $this->createUserWithRole('PM');
        $region = Region::create([
            'name' => fake()->unique()->city(),
            'is_active' => true,
        ]);
        $project = Project::create([
            'name' => fake()->unique()->company(),
            'description' => 'Proyek uji',
            'is_active' => true,
        ]);
        $requestType = RequestType::create([
            'name' => fake()->unique()->words(2, true),
            'description' => 'Pengajuan uji',
            'is_active' => true,
        ]);

        $paymentRequest = PaymentRequest::create([
            'request_number' => 'MRG-'.fake()->unique()->numerify('########'),
            'user_id' => $pm->id,
            'region_id' => $region->id,
            'project_id' => $project->id,
            'request_type_id' => $requestType->id,
            'amount' => '1250000.00',
            'recipient_name' => 'Penerima Pengujian',
            'bank_name' => 'Bank Pengujian',
            'account_number' => '1234567890',
            'activity_description' => 'Pengujian alur approval.',
            'status' => 'submitted',
            'current_stage' => 'admin_finance',
            'submission_cycle' => 1,
            'submitted_at' => now(),
        ]);

        return [$paymentRequest, $pm];
    }

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(
            ['name' => $roleName],
            ['description' => $roleName]
        );

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    private function signatureDataUrl(): string
    {
        $width = 800;
        $height = 220;
        $whiteRow = "\0".str_repeat("\xff\xff\xff\xff", $width);
        $signatureRow = "\0"
            .str_repeat("\xff\xff\xff\xff", 120)
            .str_repeat("\x11\x11\x11\xff", $width - 240)
            .str_repeat("\xff\xff\xff\xff", 120);
        $imageData = str_repeat($whiteRow, 109)
            .$signatureRow
            .str_repeat($whiteRow, $height - 110);

        $chunk = static fn (string $type, string $data): string => pack('N', strlen($data))
                .$type
                .$data
                .pack('N', crc32($type.$data));

        $png = "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNC5', $width, $height, 8, 6, 0, 0, 0))
            .$chunk('IDAT', gzcompress($imageData))
            .$chunk('IEND', '');

        return 'data:image/png;base64,'.base64_encode($png);
    }
}
