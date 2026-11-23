<?php

namespace App\Http\Controllers\PaymentRequests;

use App\Http\Controllers\Controller;
use App\Models\PaymentRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class DisbursementController extends Controller
{
    public function store(Request $request, PaymentRequest $paymentRequest): RedirectResponse
    {
        $validated = $request->validate([
            'proof_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'transferred_at' => ['required', 'date_format:Y-m-d'],
            'transferred_amount' => ['required', 'numeric', 'gte:0'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ], [
            'proof_file.required' => 'Bukti transfer wajib diunggah.',
            'proof_file.mimes' => 'Bukti transfer harus berupa PDF, JPG, JPEG, atau PNG.',
            'proof_file.max' => 'Ukuran bukti transfer maksimal 5 MB.',
            'transferred_at.required' => 'Tanggal transfer wajib diisi.',
            'transferred_at.date_format' => 'Format tanggal transfer tidak valid.',
            'transferred_amount.required' => 'Nominal pencairan wajib diisi.',
        ]);

        abort_unless(
            $request->user()->role?->name === 'Head Admin Finance',
            403,
            'Hanya Head Admin Finance yang dapat mencatat pencairan.'
        );

        $storedPath = null;
        $disk = Storage::disk('local');

        try {
            DB::transaction(function () use (
                $request,
                $paymentRequest,
                $validated,
                &$storedPath
            ): void {
                $lockedRequest = PaymentRequest::query()
                    ->lockForUpdate()
                    ->findOrFail($paymentRequest->id);

                if ($lockedRequest->status !== 'approved') {
                    throw ValidationException::withMessages([
                        'disbursement' => 'Pencairan hanya dapat dicatat setelah Owner menyetujui.',
                    ]);
                }

                if ($lockedRequest->disbursements()->exists()) {
                    throw ValidationException::withMessages([
                        'disbursement' => 'Pencairan untuk pengajuan ini sudah pernah dicatat.',
                    ]);
                }

                $approvedAmount = (int) round(((float) $lockedRequest->amount) * 100);
                $submittedAmount = (int) round(((float) $validated['transferred_amount']) * 100);

                if ($approvedAmount !== $submittedAmount) {
                    throw ValidationException::withMessages([
                        'transferred_amount' => 'Nominal pencairan harus sama dengan nominal pengajuan.',
                    ]);
                }

                $storedPath = $validated['proof_file']->store(
                    'disbursement-proofs/'.$lockedRequest->id,
                    'local'
                );

                if ($storedPath === false) {
                    throw new RuntimeException('Gagal menyimpan bukti transfer.');
                }

                $lockedRequest->disbursements()->create([
                    'recorded_by' => $request->user()->id,
                    'transferred_amount' => $lockedRequest->amount,
                    'transferred_at' => CarbonImmutable::createFromFormat(
                        'Y-m-d',
                        $validated['transferred_at']
                    )->startOfDay(),
                    'proof_file' => $storedPath,
                    'notes' => $validated['notes'] ?? null,
                ]);

                $lockedRequest->update([
                    'status' => 'completed',
                    'current_stage' => null,
                ]);
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($storedPath !== null && ! $disk->delete($storedPath)) {
                Log::error('Gagal membersihkan bukti transfer setelah transaksi pencairan gagal.', [
                    'payment_request_id' => $paymentRequest->id,
                    'path' => $storedPath,
                ]);
            }

            throw $exception;
        }

        return back()->with('success', 'Pencairan dan bukti transfer berhasil dicatat.');
    }
}
