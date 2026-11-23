<?php

namespace App\Http\Controllers\PM;

use App\Enums\ApprovalStage;
use App\Http\Controllers\Controller;
use App\Models\PaymentRequest;
use App\Models\Project;
use App\Models\Region;
use App\Models\RequestAttachment;
use App\Models\RequestType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Throwable;

class PaymentRequestController extends Controller
{
    public function previewAttachment(
        Request $request,
        PaymentRequest $paymentRequest,
        RequestAttachment $attachment
    ) {
        // Pastikan pengajuan milik PM yang login.
        $this->ensureOwner($request, $paymentRequest);

        // Pastikan dokumen benar-benar milik pengajuan ini.
        abort_unless(
            $attachment->payment_request_id === $paymentRequest->id,
            404,
            'Dokumen tidak ditemukan.'
        );

        $disk = Storage::disk('local');

        abort_unless(
            $disk->exists($attachment->file_path),
            404,
            'File dokumen tidak ditemukan.'
        );

        // Hanya format aman yang dapat ditampilkan di browser.
        $allowedTypes = [
            'image/jpeg',
            'image/png',
            'application/pdf',
        ];

        abort_unless(
            in_array($attachment->mime_type, $allowedTypes, true),
            415,
            'Format dokumen tidak mendukung preview.'
        );

        return response()->file(
            $disk->path($attachment->file_path),
            [
                'Content-Type' => $attachment->mime_type,
                'Content-Disposition' => 'inline',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    /**
     * Menampilkan daftar pengajuan milik PM.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:50'],
            'per_page' => [
                'nullable',
                'integer',
                Rule::in([10, 20, 50]),
            ],
        ]);

        $search = trim($filters['search'] ?? '');
        $status = $filters['status'] ?? '';
        $perPage = (int) ($filters['per_page'] ?? 10);

        $requests = PaymentRequest::query()
            ->with([
                'region:id,name',
                'project:id,name',
                'requestType:id,name',
            ])
            ->where('user_id', $request->user()->id)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query
                        ->where('request_number', 'like', "%{$search}%")
                        ->orWhere('recipient_name', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('PM/PaymentRequests/Index', [
            'requests' => $requests,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'per_page' => $perPage,
            ],
        ]);
    }

    /**
     * Menampilkan formulir pengajuan.
     */
    public function create(): Response
    {
        return Inertia::render('PM/PaymentRequests/Create', [
            'regions' => Region::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),

            'projects' => Project::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),

            'requestTypes' => RequestType::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    /**
     * Menyimpan pengajuan sebagai draft atau langsung mengirim.
     */
    public function store(Request $request)
    {
        $validated = $this->validatePaymentRequest($request);

        $request->validate([
            'action' => ['required', 'in:draft,submit'],
        ]);

        $action = $request->input('action');

        $storedPaths = [];

        try {
            $paymentRequest = DB::transaction(function () use (
                $request,
                $validated,
                $action,
                &$storedPaths
            ) {
                $paymentRequest = PaymentRequest::create([
                    'request_number' => $this->generateRequestNumber(),
                    'user_id' => $request->user()->id,
                    'region_id' => $validated['region_id'],
                    'project_id' => $validated['project_id'],
                    'request_type_id' => $validated['request_type_id'],
                    'amount' => $validated['amount'],
                    'recipient_name' => $validated['recipient_name'],
                    'bank_name' => $validated['bank_name'],
                    'account_number' => $validated['account_number'],
                    'activity_description' => $validated['activity_description'],
                    'status' => $action === 'draft'
                        ? 'draft'
                        : 'submitted',
                    'current_stage' => $action === 'submit'
                        ? ApprovalStage::AdminFinance->value
                        : null,
                    'submission_cycle' => 1,
                    'submitted_at' => $action === 'submit'
                        ? now()
                        : null,
                ]);

                foreach ($request->file('attachments', []) as $file) {
                    $path = $file->store(
                        'payment-requests/'.$paymentRequest->id,
                        'local'
                    );

                    if ($path === false) {
                        throw new RuntimeException(
                            'Gagal menyimpan dokumen pendukung.'
                        );
                    }

                    $storedPaths[] = $path;

                    $paymentRequest->attachments()->create([
                        'uploaded_by' => $request->user()->id,
                        'original_name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                    ]);
                }

                return $paymentRequest;
            });
        } catch (Throwable $exception) {
            // File tidak ikut rollback transaksi database.
            // Bersihkan file yang sudah tersimpan jika terjadi kegagalan.
            if (! empty($storedPaths)) {
                Storage::disk('local')->delete($storedPaths);
            }

            throw $exception;
        }

        return redirect()
            ->route('pm.payment-requests.index')
            ->with(
                'success',
                $action === 'draft'
                    ? 'Draft pengajuan berhasil disimpan.'
                    : 'Pengajuan berhasil dikirim ke Admin Finance.'
            );
    }

    /**
     * Menampilkan detail pengajuan milik PM.
     */
    public function show(Request $request, PaymentRequest $paymentRequest): Response
    {
        $this->ensureOwner($request, $paymentRequest);

        $paymentRequest->load([
            'region',
            'project',
            'requestType',
            'attachments',
            'approvalHistories.approver:id,name',
            'disbursements.recorder:id,name',
        ]);

        $stage = $paymentRequest->current_stage
            ? ApprovalStage::tryFrom($paymentRequest->current_stage)
            : null;

        return Inertia::render('PM/PaymentRequests/Show', [
            'paymentRequest' => $paymentRequest,
            'currentStageLabel' => $stage?->roleName(),
        ]);
    }

    /**
     * Menampilkan formulir edit draft.
     */
    public function edit(Request $request, PaymentRequest $paymentRequest): Response
    {
        $this->ensureEditable($request, $paymentRequest);
        $paymentRequest->load([
            'region',
            'project',
            'requestType',
            'attachments',
        ]);

        return Inertia::render('PM/PaymentRequests/Edit', [
            'paymentRequest' => $paymentRequest,

            'regions' => Region::query()
                ->where('is_active', true)
                ->orWhere('id', $paymentRequest->region_id)
                ->orderBy('name')
                ->get(['id', 'name', 'is_active']),

            'projects' => Project::query()
                ->where('is_active', true)
                ->orWhere('id', $paymentRequest->project_id)
                ->orderBy('name')
                ->get(['id', 'name', 'is_active']),

            'requestTypes' => RequestType::query()
                ->where('is_active', true)
                ->orWhere('id', $paymentRequest->request_type_id)
                ->orderBy('name')
                ->get(['id', 'name', 'is_active']),
        ]);

    }

    /**
     * Memperbarui pengajuan yang masih draft
     * atau dikembalikan untuk revisi.
     */
    public function update(
        Request $request,
        PaymentRequest $paymentRequest
    ) {
        // Validasi seluruh data wajib terlebih dahulu.
        $validated = $this->validatePaymentRequest($request, $paymentRequest);
        $uploadedFiles = $validated['attachments'] ?? [];
        $removeAttachmentIds = $validated['remove_attachments'] ?? [];
        unset($validated['attachments'], $validated['remove_attachments']);

        $storedPaths = [];
        $removedPaths = [];
        $disk = Storage::disk('local');

        try {
            DB::transaction(function () use (
                $request,
                $paymentRequest,
                $validated,
                $uploadedFiles,
                $removeAttachmentIds,
                &$storedPaths,
                &$removedPaths

            ): void {
                // Kunci baris agar status tidak berubah
                // saat proses pembaruan berlangsung.
                $lockedRequest = PaymentRequest::query()
                    ->lockForUpdate()
                    ->findOrFail($paymentRequest->id);

                // Pastikan pengajuan milik PM yang login
                // dan berstatus draft atau returned.
                $this->ensureEditable($request, $lockedRequest);

                $attachmentsToRemove = $lockedRequest->attachments()
                    ->whereIn('id', $removeAttachmentIds)
                    ->get();

                if ($attachmentsToRemove->count() !== count($removeAttachmentIds)) {
                    throw ValidationException::withMessages([
                        'remove_attachments' => 'Lampiran yang akan dihapus tidak lagi tersedia.',
                    ]);
                }

                $remainingAttachmentCount = $lockedRequest->attachments()->count()
                    - $attachmentsToRemove->count();

                if ($remainingAttachmentCount + count($uploadedFiles) > 5) {
                    throw ValidationException::withMessages([
                        'attachments' => 'Maksimal 5 dokumen pendukung untuk satu pengajuan.',
                    ]);
                }

                $lockedRequest->update($validated);

                foreach ($uploadedFiles as $file) {
                    $path = $file->store(
                        'payment-requests/'.$lockedRequest->id,
                        'local'
                    );

                    if ($path === false) {
                        throw new RuntimeException(
                            'Gagal menyimpan dokumen pendukung.'
                        );
                    }

                    $storedPaths[] = $path;

                    $lockedRequest->attachments()->create([
                        'uploaded_by' => $request->user()->id,
                        'original_name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                    ]);
                }

                foreach ($attachmentsToRemove as $attachment) {
                    $removedPaths[] = $attachment->file_path;

                    if (! $attachment->delete()) {
                        throw new RuntimeException(
                            'Gagal menghapus data dokumen pendukung.'
                        );
                    }
                }
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($storedPaths !== [] && ! $disk->delete($storedPaths)) {
                Log::error('Gagal membersihkan dokumen baru setelah pembaruan pengajuan gagal.', [
                    'payment_request_id' => $paymentRequest->id,
                    'paths' => $storedPaths,
                ]);
            }

            throw $exception;
        }

        if ($removedPaths !== [] && ! $disk->delete($removedPaths)) {
            Log::error('Gagal membersihkan dokumen yang dihapus dari pengajuan.', [
                'payment_request_id' => $paymentRequest->id,
                'paths' => $removedPaths,
            ]);
        }

        return redirect()
            ->route('pm.payment-requests.index')
            ->with(
                'success',
                'Pengajuan berhasil diperbarui.'
            );
    }

    /**
     * Mengirim draft atau mengirim ulang pengajuan yang dikembalikan.
     */
    public function submit(
        Request $request,
        PaymentRequest $paymentRequest
    ) {
        DB::transaction(function () use ($request, $paymentRequest) {
            $paymentRequest = PaymentRequest::query()
                ->lockForUpdate()
                ->findOrFail($paymentRequest->id);

            $this->ensureEditable($request, $paymentRequest);
            $this->ensureMasterDataActive($paymentRequest);

            $isResubmission = $paymentRequest->status === 'returned';

            $paymentRequest->update([
                'status' => 'submitted',
                'current_stage' => ApprovalStage::AdminFinance->value,
                'submission_cycle' => $isResubmission
                    ? $paymentRequest->submission_cycle + 1
                    : $paymentRequest->submission_cycle,
                'submitted_at' => now(),
            ]);
        });

        return redirect()
            ->route('pm.payment-requests.index')
            ->with(
                'success',
                'Pengajuan berhasil dikirim ke Admin Finance.'
            );
    }

    /**
     * Menghapus pengajuan yang masih draft.
     *
     * Pengajuan yang pernah masuk proses approval
     * tidak boleh dihapus oleh PM.
     */
    public function destroy(
        Request $request,
        PaymentRequest $paymentRequest
    ) {
        DB::transaction(function () use ($request, $paymentRequest) {
            $paymentRequest = PaymentRequest::query()
                ->lockForUpdate()
                ->findOrFail($paymentRequest->id);

            $this->ensureOwner($request, $paymentRequest);

            abort_unless(
                $paymentRequest->status === 'draft',
                403,
                'Hanya pengajuan yang masih draft yang dapat dihapus.'
            );

            $paymentRequest->delete();
        });

        return redirect()
            ->route('pm.payment-requests.index')
            ->with('success', 'Draft pengajuan berhasil dihapus.');
    }

    /**
     * Validasi seluruh informasi wajib pengajuan.
     */
    private function validatePaymentRequest(
        Request $request,
        ?PaymentRequest $paymentRequest = null
    ): array {
        $rules = [
            'region_id' => [
                'required',
                'integer',
                Rule::exists('regions', 'id')
                    ->where('is_active', true),
            ],
            'project_id' => [
                'required',
                'integer',
                Rule::exists('projects', 'id')
                    ->where('is_active', true),
            ],
            'request_type_id' => [
                'required',
                'integer',
                Rule::exists('request_types', 'id')
                    ->where('is_active', true),
            ],
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999999999999.99',
            ],
            'recipient_name' => [
                'required',
                'string',
                'max:255',
            ],
            'bank_name' => [
                'required',
                'string',
                'max:255',
            ],
            'account_number' => [
                'required',
                'string',
                'max:255',
            ],
            'activity_description' => [
                'required',
                'string',
                'max:5000',
            ],

            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ];

        if ($paymentRequest !== null) {
            $rules['remove_attachments'] = ['sometimes', 'array', 'max:5'];
            $rules['remove_attachments.*'] = [
                'required',
                'integer',
                'distinct',
                Rule::exists('request_attachments', 'id')
                    ->where('payment_request_id', $paymentRequest->id),
            ];
        }

        return $request->validate($rules);
    }

    /**
     * Memastikan pengajuan milik PM yang sedang login.
     */
    private function ensureOwner(
        Request $request,
        PaymentRequest $paymentRequest
    ): void {
        abort_unless(
            $paymentRequest->user_id === $request->user()->id,
            403,
            'Anda tidak memiliki akses ke pengajuan ini.'
        );
    }

    /**
     * Memastikan pengajuan masih berupa draft.
     */
    private function ensureEditable(
        Request $request,
        PaymentRequest $paymentRequest
    ): void {
        $this->ensureOwner($request, $paymentRequest);

        abort_unless(
            in_array(
                $paymentRequest->status,
                ['draft', 'returned'],
                true
            ),
            403,
            'Pengajuan hanya dapat diedit jika masih draft atau dikembalikan untuk revisi.'
        );
    }

    /**
     * Memastikan data master masih aktif sebelum dikirim.
     */
    private function ensureMasterDataActive(
        PaymentRequest $paymentRequest
    ): void {
        $regionActive = Region::query()
            ->whereKey($paymentRequest->region_id)
            ->where('is_active', true)
            ->exists();

        $projectActive = Project::query()
            ->whereKey($paymentRequest->project_id)
            ->where('is_active', true)
            ->exists();

        $typeActive = RequestType::query()
            ->whereKey($paymentRequest->request_type_id)
            ->where('is_active', true)
            ->exists();

        if (! $regionActive || ! $projectActive || ! $typeActive) {
            throw ValidationException::withMessages([
                'master_data' => 'Regional, proyek, atau jenis pengajuan sudah tidak aktif. Perbarui draft sebelum mengirim.',
            ]);
        }
    }

    /**
     * Membuat nomor pengajuan unik.
     */
    private function generateRequestNumber(): string
    {
        return 'MRG-'.now()->format('YmdHis')
            .'-'.strtoupper(bin2hex(random_bytes(4)));
    }
}
