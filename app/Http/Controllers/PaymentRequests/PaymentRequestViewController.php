<?php

namespace App\Http\Controllers\PaymentRequests;

use App\Enums\ApprovalStage;
use App\Http\Controllers\Controller;
use App\Models\ApprovalHistory;
use App\Models\Disbursement;
use App\Models\PaymentRequest;
use App\Models\RequestAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PaymentRequestViewController extends Controller
{
    private const VIEW_ROLES = [
        'Administrator Sistem',
        'PM',
        'Admin Finance',
        'PM Office',
        'Head Admin Finance',
        'Owner',
    ];

    /**
     * Daftar pengajuan yang dapat dilihat lintas role.
     */
    public function index(Request $request): Response
    {
        $role = $this->authorizeViewRole($request);
        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50])],
        ]);
        $perPage = (int) ($filters['per_page'] ?? 10);

        $query = PaymentRequest::query()
            ->with([
                'user:id,name',
                'region:id,name',
                'project:id,name',
                'requestType:id,name',
            ]);

        // PM hanya melihat pengajuan miliknya.
        // Role lain tidak dapat melihat draft.
        if ($role === 'PM') {
            $query->where('user_id', $request->user()->id);
        } else {
            $query->where('status', '!=', 'draft');
        }

        $search = trim((string) $request->query('search', ''));

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('request_number', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%");
            });
        }

        $status = $request->query('status');

        if (
            is_string($status)
            && in_array($status, [
                'draft',
                'submitted',
                'returned',
                'rejected',
                'approved',
                'completed',
            ], true)
        ) {
            $query->where('status', $status);
        }

        return Inertia::render('PaymentRequests/Index', [
            'requests' => $query
                ->latest()
                ->paginate($perPage)
                ->withQueryString(),

            'filters' => [
                'search' => $search,
                'status' => $status,
                'per_page' => $perPage,
            ],

            'currentRole' => $role,
            'baseUrl' => $request->is('approvals') ? '/approvals' : '/payment-requests',
        ]);
    }

    /**
     * Detail pengajuan lintas role.
     */
    public function show(
        Request $request,
        PaymentRequest $paymentRequest
    ): Response {
        $role = $this->authorizeView($request, $paymentRequest);

        $paymentRequest->load([
            'user:id,name',
            'region:id,name',
            'project:id,name',
            'requestType:id,name',
            'attachments',
            'approvalHistories.approver:id,name',
            'disbursements.recorder:id,name',
        ]);

        $stage = $paymentRequest->current_stage
            ? ApprovalStage::tryFrom($paymentRequest->current_stage)
            : null;

        return Inertia::render('PaymentRequests/Show', [
            'paymentRequest' => $paymentRequest,
            'currentRole' => $role,
            'currentUserName' => $request->user()->name,
            'currentStageLabel' => $stage?->roleName(),
            'canDecide' => $paymentRequest->status === 'submitted'
                && $stage?->roleName() === $role,
            'canDisburse' => $role === 'Head Admin Finance'
                && $paymentRequest->status === 'approved'
                && $paymentRequest->disbursements->isEmpty(),
        ]);
    }

    /**
     * Preview dokumen pengajuan untuk role yang berwenang.
     */
    public function previewAttachment(
        Request $request,
        PaymentRequest $paymentRequest,
        RequestAttachment $attachment
    ): BinaryFileResponse {
        $this->authorizeView($request, $paymentRequest);

        // Pastikan lampiran benar-benar milik pengajuan ini.
        abort_unless(
            $attachment->payment_request_id === $paymentRequest->id,
            404
        );

        $allowedMimeTypes = [
            'image/jpeg',
            'image/png',
            'application/pdf',
        ];

        abort_unless(
            in_array($attachment->mime_type, $allowedMimeTypes, true),
            415
        );

        $disk = Storage::disk('local');

        abort_unless(
            $disk->exists($attachment->file_path),
            404
        );

        return response()->file(
            $disk->path($attachment->file_path),
            [
                'Content-Type' => $attachment->mime_type,
                'Content-Disposition' => 'inline',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }

    public function previewApprovalSignature(
        Request $request,
        PaymentRequest $paymentRequest,
        ApprovalHistory $approvalHistory
    ): BinaryFileResponse {
        $this->authorizeView($request, $paymentRequest);

        abort_unless(
            $approvalHistory->payment_request_id === $paymentRequest->id,
            404
        );

        abort_unless(
            $approvalHistory->action === 'approved'
                && $approvalHistory->signature_path !== null,
            404
        );

        $disk = Storage::disk('local');

        abort_unless($disk->exists($approvalHistory->signature_path), 404);

        return response()->file(
            $disk->path($approvalHistory->signature_path),
            [
                'Content-Type' => 'image/png',
                'Content-Disposition' => 'inline',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }

    public function previewDisbursementProof(
        Request $request,
        PaymentRequest $paymentRequest,
        Disbursement $disbursement
    ): BinaryFileResponse {
        $this->authorizeView($request, $paymentRequest);

        abort_unless(
            $disbursement->payment_request_id === $paymentRequest->id,
            404
        );

        $disk = Storage::disk('local');
        $path = $disbursement->proof_file;

        abort_unless($disk->exists($path), 404);

        $mimeType = mime_content_type($disk->path($path));

        abort_unless(
            in_array($mimeType, [
                'application/pdf',
                'image/jpeg',
                'image/png',
            ], true),
            415
        );

        return response()->file(
            $disk->path($path),
            [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'inline',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }

    private function authorizeViewRole(Request $request): string
    {
        $role = $request->user()->role?->name;

        abort_unless(
            is_string($role) && in_array($role, self::VIEW_ROLES, true),
            403
        );

        return $role;
    }

    private function authorizeView(
        Request $request,
        PaymentRequest $paymentRequest
    ): string {
        $role = $this->authorizeViewRole($request);

        if ($role === 'PM') {
            abort_unless(
                $paymentRequest->user_id === $request->user()->id,
                403
            );
        } else {
            abort_if($paymentRequest->status === 'draft', 403);
        }

        return $role;
    }
}
