<?php

namespace Tests\Feature;

use App\Models\PaymentRequest;
use App\Models\Project;
use App\Models\Region;
use App\Models\RequestAttachment;
use App\Models\RequestType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentRequestAttachmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_pm_can_add_attachments_to_draft_and_returned_requests(): void
    {
        Storage::fake('local');

        foreach (['draft', 'returned'] as $status) {
            [$paymentRequest, $pm] = $this->createEditableRequest($status);
            $file = UploadedFile::fake()->createWithContent(
                "{$status}.pdf",
                "%PDF-1.4\nDokumen pendukung.\n"
            );

            $this->actingAs($pm)
                ->post(
                    route('pm.payment-requests.update', $paymentRequest),
                    [
                        ...$this->requestData($paymentRequest),
                        '_method' => 'PUT',
                        'attachments' => [$file],
                    ]
                )
                ->assertRedirect(route('pm.payment-requests.index'));

            $attachment = $paymentRequest->attachments()->firstOrFail();

            $this->assertSame($pm->id, $attachment->uploaded_by);
            $this->assertSame($status, $paymentRequest->fresh()->status);
            Storage::disk('local')->assertExists($attachment->file_path);
        }
    }

    public function test_pm_can_remove_an_existing_attachment_and_add_a_replacement(): void
    {
        Storage::fake('local');

        [$paymentRequest, $pm] = $this->createEditableRequest('returned');
        $existingAttachment = $this->createAttachment($paymentRequest, $pm);
        Storage::disk('local')->put($existingAttachment->file_path, 'old document');

        $newFile = UploadedFile::fake()->createWithContent(
            'replacement.pdf',
            "%PDF-1.4\nDokumen pengganti.\n"
        );

        $this->actingAs($pm)
            ->post(
                route('pm.payment-requests.update', $paymentRequest),
                [
                    ...$this->requestData($paymentRequest),
                    '_method' => 'PUT',
                    'attachments' => [$newFile],
                    'remove_attachments' => [$existingAttachment->id],
                ]
            )
            ->assertRedirect(route('pm.payment-requests.index'));

        $this->assertDatabaseMissing('request_attachments', [
            'id' => $existingAttachment->id,
        ]);
        Storage::disk('local')->assertMissing($existingAttachment->file_path);

        $replacement = $paymentRequest->attachments()->firstOrFail();
        $this->assertSame('replacement.pdf', $replacement->original_name);
        Storage::disk('local')->assertExists($replacement->file_path);
    }

    public function test_pm_cannot_remove_an_attachment_from_another_request(): void
    {
        Storage::fake('local');

        [$paymentRequest, $pm] = $this->createEditableRequest('draft');
        [$otherRequest] = $this->createEditableRequest('draft', $pm);
        $otherAttachment = $this->createAttachment($otherRequest, $pm);
        Storage::disk('local')->put($otherAttachment->file_path, 'other document');

        $this->actingAs($pm)
            ->from(route('pm.payment-requests.edit', $paymentRequest))
            ->post(
                route('pm.payment-requests.update', $paymentRequest),
                [
                    ...$this->requestData($paymentRequest),
                    '_method' => 'PUT',
                    'remove_attachments' => [$otherAttachment->id],
                ]
            )
            ->assertInvalid('remove_attachments.0');

        $this->assertDatabaseHas('request_attachments', [
            'id' => $otherAttachment->id,
            'payment_request_id' => $otherRequest->id,
        ]);
        Storage::disk('local')->assertExists($otherAttachment->file_path);
    }

    public function test_pm_cannot_exceed_five_attachments_per_request(): void
    {
        Storage::fake('local');

        [$paymentRequest, $pm] = $this->createEditableRequest('draft');

        for ($index = 0; $index < 5; $index++) {
            $this->createAttachment($paymentRequest, $pm, "existing-{$index}.pdf");
        }

        $this->actingAs($pm)
            ->from(route('pm.payment-requests.edit', $paymentRequest))
            ->post(
                route('pm.payment-requests.update', $paymentRequest),
                [
                    ...$this->requestData($paymentRequest),
                    '_method' => 'PUT',
                    'attachments' => [
                        UploadedFile::fake()->createWithContent(
                            'sixth.pdf',
                            "%PDF-1.4\nDokumen keenam.\n"
                        ),
                    ],
                ]
            )
            ->assertInvalid([
                'attachments' => 'Maksimal 5 dokumen pendukung untuk satu pengajuan.',
            ]);

        $this->assertDatabaseCount('request_attachments', 5);
    }

    private function createEditableRequest(
        string $status,
        ?User $pm = null
    ): array {
        $pm ??= $this->createPm();

        $region = Region::create([
            'name' => fake()->unique()->city(),
            'is_active' => true,
        ]);
        $project = Project::create([
            'name' => fake()->unique()->company(),
            'description' => 'Proyek uji lampiran.',
            'is_active' => true,
        ]);
        $requestType = RequestType::create([
            'name' => fake()->unique()->words(2, true),
            'description' => 'Pengajuan uji lampiran.',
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
            'activity_description' => 'Pengujian pengelolaan lampiran.',
            'status' => $status,
            'current_stage' => null,
            'submission_cycle' => 1,
        ]);

        return [$paymentRequest, $pm];
    }

    private function createAttachment(
        PaymentRequest $paymentRequest,
        User $pm,
        string $fileName = 'existing.pdf'
    ): RequestAttachment {
        return $paymentRequest->attachments()->create([
            'uploaded_by' => $pm->id,
            'original_name' => $fileName,
            'file_path' => "payment-requests/{$paymentRequest->id}/{$fileName}",
            'mime_type' => 'application/pdf',
            'file_size' => 128,
        ]);
    }

    private function requestData(PaymentRequest $paymentRequest): array
    {
        return [
            'region_id' => $paymentRequest->region_id,
            'project_id' => $paymentRequest->project_id,
            'request_type_id' => $paymentRequest->request_type_id,
            'amount' => $paymentRequest->amount,
            'recipient_name' => $paymentRequest->recipient_name,
            'bank_name' => $paymentRequest->bank_name,
            'account_number' => $paymentRequest->account_number,
            'activity_description' => $paymentRequest->activity_description,
        ];
    }

    private function createPm(): User
    {
        $role = Role::firstOrCreate(
            ['name' => 'PM'],
            ['description' => 'PM']
        );

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }
}
