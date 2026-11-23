<?php

namespace App\Http\Controllers\PaymentRequests;

use App\Enums\ApprovalStage;
use App\Http\Controllers\Controller;
use App\Models\PaymentRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ApprovalDecisionController extends Controller
{
    public function store(Request $request, PaymentRequest $paymentRequest): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['approved', 'returned', 'rejected'])],
            'notes' => [
                'nullable',
                'string',
                'max:3000',
                Rule::requiredIf(
                    in_array($request->input('action'), ['returned', 'rejected'], true)
                ),
            ],
            'signature' => [
                'exclude_unless:action,approved',
                'required',
                'string',
                'max:140000',
            ],
        ], [
            'notes.required' => 'Catatan wajib diisi untuk mengembalikan atau menolak pengajuan.',
            'signature.required' => 'Tanda tangan wajib dibuat sebelum persetujuan.',
        ]);

        $stage = ApprovalStage::forRoleName(
            (string) $request->user()->role?->name
        );

        abort_if($stage === null, 403, 'Role Anda tidak memiliki hak persetujuan.');

        $signatureBytes = $validated['action'] === 'approved'
            ? $this->decodeSignature($validated['signature'])
            : null;

        $storedPath = null;
        $disk = Storage::disk('local');

        try {
            DB::transaction(function () use (
                $request,
                $paymentRequest,
                $validated,
                $stage,
                $signatureBytes,
                $disk,
                &$storedPath
            ): void {
                $lockedRequest = PaymentRequest::query()
                    ->lockForUpdate()
                    ->findOrFail($paymentRequest->id);

                abort_unless(
                    $lockedRequest->status === 'submitted'
                        && $lockedRequest->current_stage === $stage->value,
                    403,
                    'Pengajuan sudah berubah atau bukan giliran persetujuan Anda.'
                );

                if ($validated['action'] === 'approved') {
                    $storedPath = sprintf(
                        'approval-signatures/%d/cycle-%d/%s.png',
                        $lockedRequest->id,
                        $lockedRequest->submission_cycle,
                        Str::uuid()
                    );

                    if (! $disk->put($storedPath, $signatureBytes)) {
                        throw new RuntimeException(
                            'Gagal menyimpan tanda tangan persetujuan.'
                        );
                    }
                }

                $lockedRequest->approvalHistories()->create([
                    'approver_id' => $request->user()->id,
                    'stage' => $stage->value,
                    'action' => $validated['action'],
                    'notes' => $validated['notes'] ?? null,
                    'signature_path' => $storedPath,
                    'cycle_number' => $lockedRequest->submission_cycle,
                    'acted_at' => now(),
                ]);

                if ($validated['action'] === 'approved') {
                    $nextStage = $stage->next();

                    $lockedRequest->update([
                        'status' => $nextStage === null ? 'approved' : 'submitted',
                        'current_stage' => $nextStage?->value,
                    ]);

                    return;
                }

                $lockedRequest->update([
                    'status' => $validated['action'],
                    'current_stage' => null,
                ]);
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($storedPath !== null && ! $disk->delete($storedPath)) {
                Log::error('Gagal membersihkan file tanda tangan setelah transaksi approval gagal.', [
                    'payment_request_id' => $paymentRequest->id,
                    'path' => $storedPath,
                ]);
            }

            throw $exception;
        }

        $messages = [
            'approved' => 'Persetujuan berhasil dicatat.',
            'returned' => 'Pengajuan berhasil dikembalikan kepada PM.',
            'rejected' => 'Pengajuan berhasil ditolak.',
        ];

        return back()->with('success', $messages[$validated['action']]);
    }

    private function decodeSignature(string $dataUrl): string
    {
        if (! preg_match(
            '/\Adata:image\/png;base64,([A-Za-z0-9+\/=]+)\z/',
            $dataUrl,
            $matches
        )) {
            throw ValidationException::withMessages([
                'signature' => 'Format tanda tangan tidak valid. Silakan gambar ulang.',
            ]);
        }

        $image = base64_decode($matches[1], true);

        if ($image === false || strlen($image) > 102400) {
            throw ValidationException::withMessages([
                'signature' => 'Ukuran tanda tangan tidak valid.',
            ]);
        }

        $imageInfo = getimagesizefromstring($image);
        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($image);

        if (
            ! str_starts_with($image, "\x89PNG\r\n\x1a\n")
            || $mimeType !== 'image/png'
            || $imageInfo === false
            || $imageInfo['mime'] !== 'image/png'
            || $imageInfo[0] < 100
            || $imageInfo[0] > 1600
            || $imageInfo[1] < 40
            || $imageInfo[1] > 600
        ) {
            throw ValidationException::withMessages([
                'signature' => 'Tanda tangan harus berupa gambar PNG dengan ukuran yang valid.',
            ]);
        }

        return $image;
    }
}
