<?php

namespace Tests\Feature;

use App\Models\Disbursement;
use App\Models\PaymentRequest;
use App\Models\Project;
use App\Models\Region;
use App\Models\RequestType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class PaymentRequestDisbursementTest extends TestCase
{
    use RefreshDatabase;

    public function test_head_admin_finance_records_a_transfer_and_private_proof(): void
    {
        Storage::fake('local');

        [$paymentRequest, $pm] = $this->createApprovedRequest();
        $headAdminFinance = $this->createUserWithRole('Head Admin Finance');
        $proof = UploadedFile::fake()->createWithContent(
            'bukti-transfer.pdf',
            "%PDF-1.4\nBukti transfer uji.\n"
        );

        $this->actingAs($headAdminFinance)
            ->from(route('payment-requests.show', $paymentRequest))
            ->post(route('payment-requests.disbursements.store', $paymentRequest), [
                'proof_file' => $proof,
                'transferred_at' => '2026-11-20',
                'transferred_amount' => '1250000',
                'notes' => 'Transfer telah dilakukan.',
            ])
            ->assertRedirect(route('payment-requests.show', $paymentRequest));

        $disbursement = Disbursement::query()
            ->where('payment_request_id', $paymentRequest->id)
            ->firstOrFail();

        $this->assertSame($headAdminFinance->id, $disbursement->recorded_by);
        $this->assertSame('1250000.00', $disbursement->transferred_amount);
        $this->assertSame('2026-11-20', $disbursement->transferred_at->format('Y-m-d'));
        $this->assertSame('completed', $paymentRequest->fresh()->status);
        Storage::disk('local')->assertExists($disbursement->proof_file);

        $this->actingAs($pm)
            ->get($disbursement->proof_url)
            ->assertOk();
    }

    public function test_only_head_admin_finance_can_record_disbursement(): void
    {
        [$paymentRequest] = $this->createApprovedRequest();

        $this->actingAs($this->createUserWithRole('Owner'))
            ->post(route('payment-requests.disbursements.store', $paymentRequest), [
                'proof_file' => UploadedFile::fake()->createWithContent(
                    'bukti-transfer.pdf',
                    "%PDF-1.4\nBukti transfer uji.\n"
                ),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('disbursements', 0);
        $this->assertSame('approved', $paymentRequest->fresh()->status);
    }

    public function test_disbursement_requires_an_approved_request_and_transfer_proof(): void
    {
        [$paymentRequest] = $this->createApprovedRequest();
        $paymentRequest->update([
            'status' => 'submitted',
            'current_stage' => 'owner',
        ]);

        $this->actingAs($this->createUserWithRole('Head Admin Finance'))
            ->from(route('payment-requests.show', $paymentRequest))
            ->post(route('payment-requests.disbursements.store', $paymentRequest))
            ->assertInvalid([
                'proof_file' => 'Bukti transfer wajib diunggah.',
            ]);

        $this->assertDatabaseCount('disbursements', 0);
        $this->assertSame('submitted', $paymentRequest->fresh()->status);
    }

    public function test_disbursement_amount_must_equal_the_approved_request_amount(): void
    {
        Storage::fake('local');

        [$paymentRequest] = $this->createApprovedRequest();
        $headAdminFinance = $this->createUserWithRole('Head Admin Finance');

        $this->actingAs($headAdminFinance)
            ->from(route('payment-requests.show', $paymentRequest))
            ->post(route('payment-requests.disbursements.store', $paymentRequest), [
                'proof_file' => UploadedFile::fake()->createWithContent(
                    'bukti-transfer.pdf',
                    "%PDF-1.4\nBukti transfer uji.\n"
                ),
                'transferred_at' => '2026-11-20',
                'transferred_amount' => '1249999',
            ])
            ->assertInvalid([
                'transferred_amount' => 'Nominal pencairan harus sama dengan nominal pengajuan.',
            ]);

        $this->assertDatabaseCount('disbursements', 0);
        $this->assertSame('approved', $paymentRequest->fresh()->status);
    }

    public function test_head_and_administrator_can_open_disbursement_pages_but_pm_cannot(): void
    {
        [$paymentRequest] = $this->createApprovedRequest();

        $this->actingAs($this->createUserWithRole('Head Admin Finance'))
            ->get(route('disbursements.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Disbursements/Index')
                ->where('history', false)
                ->where('currentRole', 'Head Admin Finance'));

        $this->actingAs($this->createUserWithRole('Administrator Sistem'))
            ->get(route('disbursements.history'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Disbursements/Index')
                ->where('history', true)
                ->where('currentRole', 'Administrator Sistem'));

        $this->actingAs($this->createUserWithRole('PM'))
            ->get(route('disbursements.index'))
            ->assertForbidden();

        $this->assertSame('approved', $paymentRequest->fresh()->status);
    }

    private function createApprovedRequest(): array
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
            'activity_description' => 'Pengujian proses pencairan.',
            'status' => 'approved',
            'current_stage' => null,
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
}
