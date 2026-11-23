<?php

namespace App\Http\Controllers\PaymentRequests;

use App\Http\Controllers\Controller;
use App\Models\PaymentRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DisbursementViewController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorizeDisbursementViewer($request);

        return $this->renderPage($request, false);
    }

    public function history(Request $request): Response
    {
        $this->authorizeDisbursementViewer($request);

        return $this->renderPage($request, true);
    }

    private function renderPage(Request $request, bool $history): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50])],
        ]);

        $search = trim($filters['search'] ?? '');
        $perPage = (int) ($filters['per_page'] ?? 10);

        $query = PaymentRequest::query()
            ->with([
                'user:id,name',
                'region:id,name',
                'project:id,name',
                'requestType:id,name',
                'disbursements.recorder:id,name',
            ])
            ->when($history, function ($query): void {
                $query->where('status', 'completed')
                    ->whereHas('disbursements');
            }, function ($query): void {
                $query->where('status', 'approved')
                    ->whereDoesntHave('disbursements');
            });

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query
                    ->where('request_number', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%");
            });
        }

        $requests = $query
            ->latest('updated_at')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('Disbursements/Index', [
            'requests' => $requests,
            'filters' => [
                'search' => $search,
                'per_page' => $perPage,
            ],
            'history' => $history,
            'currentRole' => $request->user()->role?->name,
        ]);
    }

    private function authorizeDisbursementViewer(Request $request): void
    {
        $role = $request->user()->role?->name;

        abort_unless(
            in_array($role, ['Head Admin Finance', 'Administrator Sistem'], true),
            403,
            'Anda tidak memiliki akses ke menu pencairan.'
        );
    }
}
