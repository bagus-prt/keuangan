<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalStage;
use App\Models\ApprovalHistory;
use App\Models\Disbursement;
use App\Models\PaymentRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    private const ROLES = [
        'Administrator Sistem',
        'PM',
        'Admin Finance',
        'PM Office',
        'Head Admin Finance',
        'Owner',
    ];

    public function index(Request $request): Response
    {
        $role = (string) $request->user()->role?->name;

        abort_unless(in_array($role, self::ROLES, true), 403);

        $filters = $request->validate([
            'period' => ['nullable', Rule::in(['month', '3months', '6months', 'year'])],
        ]);

        $period = (string) ($filters['period'] ?? '6months');
        $start = $this->periodStart($period);

        $dashboard = match ($role) {
            'Administrator Sistem' => $this->administratorDashboard($start),
            'PM' => $this->pmDashboard($request->user(), $start),
            'Admin Finance', 'PM Office' => $this->approvalDashboard($request->user(), $role, $start),
            'Head Admin Finance' => $this->headDashboard($start),
            'Owner' => $this->ownerDashboard($start),
        };

        $dashboard['role'] = $role;
        $dashboard['period'] = $period;

        return Inertia::render('Admin/Dashboard', $dashboard);
    }

    private function administratorDashboard(Carbon $start): array
    {
        $submitted = PaymentRequest::query()->where('status', '!=', 'draft');

        $stats = [
            ['label' => 'Total Pengguna Aktif', 'value' => (string) User::query()->where('is_active', true)->count(), 'format' => 'number', 'tone' => 'green', 'icon' => 'users'],
            ['label' => 'Total Pengajuan', 'value' => (string) (clone $submitted)->count(), 'format' => 'number', 'tone' => 'blue', 'icon' => 'files'],
            ['label' => 'Pengajuan Dalam Proses', 'value' => (string) PaymentRequest::query()->where('status', 'submitted')->count(), 'format' => 'number', 'tone' => 'amber', 'icon' => 'clock'],
            ['label' => 'Pengajuan Selesai', 'value' => (string) PaymentRequest::query()->where('status', 'completed')->count(), 'format' => 'number', 'tone' => 'green', 'icon' => 'check'],
        ];

        $trendRequests = (clone $submitted)
            ->where('submitted_at', '>=', $start)
            ->whereNotNull('submitted_at')
            ->get(['submitted_at']);

        $disbursements = Disbursement::query()
            ->whereBetween('transferred_at', [$start, now()])
            ->get(['transferred_at', 'transferred_amount']);

        $regionalRows = PaymentRequest::query()
            ->where('status', '!=', 'draft')
            ->join('regions', 'regions.id', '=', 'payment_requests.region_id')
            ->selectRaw('regions.name as name, count(*) as value')
            ->groupBy('regions.id', 'regions.name')
            ->orderByDesc('value')
            ->get();

        $approvalActivities = ApprovalHistory::query()
            ->with(['approver:id,name', 'approver.role:id,name', 'paymentRequest:id,request_number'])
            ->latest('acted_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get()
            ->map(fn (ApprovalHistory $history) => [
                'id' => $history->id,
                'approver' => $history->approver?->name,
                'role' => $history->approver?->role?->name,
                'request_number' => $history->paymentRequest?->request_number,
                'action' => $history->action,
                'acted_at' => $history->acted_at?->toIso8601String(),
                'payment_request_id' => $history->payment_request_id,
            ]);

        $pending = $this->pendingRequests();
        $workflow = $this->workflowCounts();

        return [
            'title' => 'Dashboard Administrator Sistem',
            'subtitle' => 'Monitoring aktivitas pengajuan dan operasional Maraga Finance',
            'stats' => $stats,
            'chart' => $this->monthlyTrend($trendRequests, 'submitted_at', $start),
            'disbursementChart' => $this->monthlyAmountTrend($disbursements, 'transferred_at', 'transferred_amount', $start),
            'distribution' => $regionalRows->map(fn ($row) => [
                'label' => $row->name,
                'value' => (int) $row->value,
            ])->values()->all(),
            'activities' => $approvalActivities,
            'tableTitle' => 'Pengajuan Tertunda',
            'tableRows' => $pending,
            'workflow' => $workflow,
            'quickActions' => [],
            'returnedRequest' => null,
            'infoBoard' => [],
        ];
    }

    private function pmDashboard(User $user, Carbon $start): array
    {
        $base = PaymentRequest::query()->where('user_id', $user->id);

        $stats = [
            ['label' => 'Total Pengajuan Saya', 'value' => (string) (clone $base)->count(), 'format' => 'number', 'tone' => 'blue', 'icon' => 'files'],
            ['label' => 'Pengajuan Dalam Proses', 'value' => (string) (clone $base)->where('status', 'submitted')->count(), 'format' => 'number', 'tone' => 'amber', 'icon' => 'clock'],
            ['label' => 'Perlu Perbaikan', 'value' => (string) (clone $base)->where('status', 'returned')->count(), 'format' => 'number', 'tone' => 'orange', 'icon' => 'alert'],
            ['label' => 'Pengajuan Selesai', 'value' => (string) (clone $base)->where('status', 'completed')->count(), 'format' => 'number', 'tone' => 'green', 'icon' => 'check'],
        ];

        $trendRequests = (clone $base)
            ->where('submitted_at', '>=', $start)
            ->whereNotNull('submitted_at')
            ->get(['submitted_at']);

        $distributionRows = (clone $base)
            ->selectRaw('status, count(*) as value')
            ->groupBy('status')
            ->get();

        $recent = (clone $base)
            ->with(['project:id,name'])
            ->latest('updated_at')
            ->limit(5)
            ->get()
            ->map(fn (PaymentRequest $request) => $this->tableRow($request));

        $returned = (clone $base)
            ->where('status', 'returned')
            ->latest('updated_at')
            ->first();

        $returnedRequest = null;

        if ($returned) {
            $latestHistory = $returned->approvalHistories()
                ->where('action', 'returned')
                ->latest('acted_at')
                ->first();

            $returnedRequest = [
                'request_number' => $returned->request_number,
                'notes' => $latestHistory?->notes,
                'payment_request_id' => $returned->id,
            ];
        }

        return [
            'title' => 'Dashboard PM',
            'subtitle' => 'Pantau pengajuan dan tindak lanjuti pengembalian',
            'stats' => $stats,
            'chart' => $this->monthlyTrend($trendRequests, 'submitted_at', $start),
            'distribution' => $distributionRows->map(fn ($row) => [
                'label' => $this->statusLabel($row->status),
                'value' => (int) $row->value,
                'tone' => $this->statusTone($row->status),
            ])->values()->all(),
            'activities' => [],
            'tableTitle' => 'Pengajuan Terbaru',
            'tableRows' => $recent,
            'workflow' => [],
            'quickActions' => [
                ['label' => 'Buat Pengajuan', 'href' => '/pm/payment-requests/create', 'tone' => 'primary'],
                ['label' => 'Pengajuan Saya', 'href' => '/pm/payment-requests', 'tone' => 'secondary'],
            ],
            'returnedRequest' => $returnedRequest,
            'infoBoard' => [],
        ];
    }

    private function approvalDashboard(User $user, string $role, Carbon $start): array
    {
        $stage = ApprovalStage::forRoleName($role);
        abort_if($stage === null, 403);

        $histories = ApprovalHistory::query()
            ->where('approver_id', $user->id)
            ->where('stage', $stage->value);

        $stats = [
            ['label' => 'Menunggu ACC Saya', 'value' => (string) PaymentRequest::query()->where('status', 'submitted')->where('current_stage', $stage->value)->count(), 'format' => 'number', 'tone' => 'amber', 'icon' => 'clock'],
            ['label' => 'Sudah Saya Setujui', 'value' => (string) (clone $histories)->where('action', 'approved')->count(), 'format' => 'number', 'tone' => 'green', 'icon' => 'check'],
            ['label' => 'Saya Kembalikan', 'value' => (string) (clone $histories)->where('action', 'returned')->count(), 'format' => 'number', 'tone' => 'orange', 'icon' => 'alert'],
            ['label' => 'Saya Tolak', 'value' => (string) (clone $histories)->where('action', 'rejected')->count(), 'format' => 'number', 'tone' => 'red', 'icon' => 'x'],
        ];

        $trend = (clone $histories)
            ->where('acted_at', '>=', $start)
            ->get(['acted_at', 'action']);

        $distribution = collect(['approved', 'returned', 'rejected'])->map(function (string $action) use ($histories) {
            return [
                'label' => $this->actionLabel($action),
                'value' => (clone $histories)->where('action', $action)->count(),
                'tone' => $this->actionTone($action),
            ];
        })->all();

        $pending = PaymentRequest::query()
            ->with(['user:id,name', 'project:id,name'])
            ->where('status', 'submitted')
            ->where('current_stage', $stage->value)
            ->latest('submitted_at')
            ->limit(7)
            ->get()
            ->map(fn (PaymentRequest $request) => $this->tableRow($request));

        $activities = (clone $histories)
            ->with(['paymentRequest:id,request_number'])
            ->latest('acted_at')
            ->limit(5)
            ->get()
            ->map(fn (ApprovalHistory $history) => [
                'id' => $history->id,
                'request_number' => $history->paymentRequest?->request_number,
                'action' => $history->action,
                'acted_at' => $history->acted_at?->toIso8601String(),
                'payment_request_id' => $history->payment_request_id,
            ]);

        return [
            'title' => "Dashboard {$role}",
            'subtitle' => 'Kelola pemeriksaan pengajuan pada tahap persetujuan Anda',
            'stats' => $stats,
            'chart' => $this->monthlyTrend($trend, 'acted_at', $start),
            'distribution' => $distribution,
            'activities' => $activities,
            'tableTitle' => "Menunggu ACC {$role}",
            'tableRows' => $pending,
            'workflow' => [],
            'quickActions' => [],
            'returnedRequest' => null,
            'infoBoard' => [],
        ];
    }

    private function headDashboard(Carbon $start): array
    {
        $stats = [
            ['label' => 'Menunggu ACC Saya', 'value' => (string) PaymentRequest::query()->where('status', 'submitted')->where('current_stage', 'head_admin_finance')->count(), 'format' => 'number', 'tone' => 'amber', 'icon' => 'clock'],
            ['label' => 'Menunggu Pencairan', 'value' => (string) PaymentRequest::query()->where('status', 'approved')->whereDoesntHave('disbursements')->count(), 'format' => 'number', 'tone' => 'blue', 'icon' => 'wallet'],
            ['label' => 'Pencairan Selesai', 'value' => (string) PaymentRequest::query()->where('status', 'completed')->count(), 'format' => 'number', 'tone' => 'green', 'icon' => 'check'],
            ['label' => 'Total Dana Dicairkan', 'value' => (string) Disbursement::query()->sum('transferred_amount'), 'format' => 'currency', 'tone' => 'green', 'icon' => 'money'],
        ];

        $disbursements = Disbursement::query()
            ->where('transferred_at', '>=', $start)
            ->get(['transferred_at', 'transferred_amount']);

        $pendingDisbursement = PaymentRequest::query()
            ->with(['user:id,name', 'project:id,name'])
            ->where('status', 'approved')
            ->whereDoesntHave('disbursements')
            ->latest('updated_at')
            ->limit(7)
            ->get()
            ->map(fn (PaymentRequest $request) => $this->tableRow($request));

        $pendingApproval = PaymentRequest::query()
            ->with(['user:id,name', 'project:id,name'])
            ->where('status', 'submitted')
            ->where('current_stage', 'head_admin_finance')
            ->latest('submitted_at')
            ->limit(5)
            ->get()
            ->map(fn (PaymentRequest $request) => $this->tableRow($request));

        return [
            'title' => 'Dashboard Head Admin Finance',
            'subtitle' => 'Persetujuan tahap ketiga dan pencairan dana',
            'stats' => $stats,
            'chart' => $this->monthlyAmountTrend($disbursements, 'transferred_at', 'transferred_amount', $start),
            'distribution' => [
                ['label' => 'Menunggu ACC Saya', 'value' => (int) $stats[0]['value'], 'tone' => 'amber'],
                ['label' => 'Menunggu ACC Owner', 'value' => PaymentRequest::query()->where('status', 'submitted')->where('current_stage', 'owner')->count(), 'tone' => 'blue'],
                ['label' => 'Menunggu Pencairan', 'value' => (int) $stats[1]['value'], 'tone' => 'orange'],
                ['label' => 'Selesai Dicairkan', 'value' => (int) $stats[2]['value'], 'tone' => 'green'],
            ],
            'activities' => [],
            'tableTitle' => 'Menunggu Pencairan',
            'tableRows' => $pendingDisbursement,
            'workflow' => $pendingApproval,
            'quickActions' => [],
            'returnedRequest' => null,
            'infoBoard' => [],
        ];
    }

    private function ownerDashboard(Carbon $start): array
    {
        $submittedRequests = PaymentRequest::query()->where('status', '!=', 'draft');
        $approvedRequests = PaymentRequest::query()->whereIn('status', ['approved', 'completed']);

        $stats = [
            ['label' => 'Menunggu Persetujuan Akhir', 'value' => (string) PaymentRequest::query()->where('status', 'submitted')->where('current_stage', 'owner')->count(), 'format' => 'number', 'tone' => 'amber', 'icon' => 'clock'],
            ['label' => 'Total Nilai Pengajuan', 'value' => (string) (clone $submittedRequests)->sum('amount'), 'format' => 'currency', 'tone' => 'blue', 'icon' => 'money'],
            ['label' => 'Total Nilai Disetujui', 'value' => (string) (clone $approvedRequests)->sum('amount'), 'format' => 'currency', 'tone' => 'green', 'icon' => 'check'],
            ['label' => 'Total Dana Dicairkan', 'value' => (string) Disbursement::query()->sum('transferred_amount'), 'format' => 'currency', 'tone' => 'green', 'icon' => 'wallet'],
        ];

        $trendRequests = (clone $submittedRequests)
            ->where('submitted_at', '>=', $start)
            ->whereNotNull('submitted_at')
            ->get(['submitted_at', 'amount']);

        $trendDisbursements = Disbursement::query()
            ->where('transferred_at', '>=', $start)
            ->get(['transferred_at', 'transferred_amount']);

        $pending = PaymentRequest::query()
            ->with(['user:id,name', 'project:id,name'])
            ->where('status', 'submitted')
            ->where('current_stage', 'owner')
            ->latest('updated_at')
            ->limit(7)
            ->get()
            ->map(fn (PaymentRequest $request) => $this->tableRow($request));

        $activities = ApprovalHistory::query()
            ->with(['paymentRequest:id,request_number'])
            ->where('stage', 'owner')
            ->latest('acted_at')
            ->limit(5)
            ->get()
            ->map(fn (ApprovalHistory $history) => [
                'id' => $history->id,
                'request_number' => $history->paymentRequest?->request_number,
                'action' => $history->action,
                'acted_at' => $history->acted_at?->toIso8601String(),
                'payment_request_id' => $history->payment_request_id,
            ]);

        $statusRows = PaymentRequest::query()
            ->where('status', '!=', 'draft')
            ->selectRaw('status, count(*) as value')
            ->groupBy('status')
            ->get();

        return [
            'title' => 'Dashboard Owner',
            'subtitle' => 'Ringkasan eksekutif pengajuan dan pencairan',
            'stats' => $stats,
            'chart' => $this->dualMonthlyTrend($trendRequests, $trendDisbursements, $start),
            'distribution' => $statusRows->map(fn ($row) => [
                'label' => $this->statusLabel($row->status),
                'value' => (int) $row->value,
                'tone' => $this->statusTone($row->status),
            ])->values()->all(),
            'activities' => $activities,
            'tableTitle' => 'Menunggu Persetujuan Akhir',
            'tableRows' => $pending,
            'workflow' => [],
            'quickActions' => [],
            'returnedRequest' => null,
            'infoBoard' => [],
        ];
    }

    private function pendingRequests(): array
    {
        return PaymentRequest::query()
            ->with(['user:id,name', 'project:id,name'])
            ->where('status', 'submitted')
            ->latest('submitted_at')
            ->orderByDesc('id')
            ->limit(4)
            ->get()
            ->map(fn (PaymentRequest $request) => $this->tableRow($request))
            ->all();
    }

    private function workflowCounts(): array
    {
        $counts = [
            'PM' => PaymentRequest::query()->where('status', 'draft')->count(),
            'Admin Finance' => PaymentRequest::query()->where('status', 'submitted')->where('current_stage', 'admin_finance')->count(),
            'PM Office' => PaymentRequest::query()->where('status', 'submitted')->where('current_stage', 'pm_office')->count(),
            'Head Admin Finance' => PaymentRequest::query()->where('status', 'submitted')->where('current_stage', 'head_admin_finance')->count(),
            'Owner' => PaymentRequest::query()->where('status', 'submitted')->where('current_stage', 'owner')->count(),
            'Pencairan' => PaymentRequest::query()->where('status', 'approved')->count(),
        ];

        return collect($counts)->map(fn (int $count, string $label) => [
            'label' => $label,
            'count' => $count,
        ])->values()->all();
    }

    private function tableRow(PaymentRequest $request): array
    {
        return [
            'id' => $request->id,
            'request_number' => $request->request_number,
            'pm' => $request->user?->name,
            'project' => $request->project?->name,
            'amount' => (float) $request->amount,
            'status' => $request->status,
            'stage' => $request->current_stage ? ApprovalStage::tryFrom($request->current_stage)?->roleName() : null,
            'date' => ($request->submitted_at ?? $request->created_at)?->toIso8601String(),
        ];
    }

    private function periodStart(string $period): Carbon
    {
        return match ($period) {
            'month' => now()->startOfMonth(),
            '3months' => now()->subMonths(2)->startOfMonth(),
            'year' => now()->startOfYear(),
            default => now()->subMonths(5)->startOfMonth(),
        };
    }

    private function monthlyTrend($rows, string $dateColumn, Carbon $start): array
    {
        $counts = $rows->groupBy(fn ($row) => $row->{$dateColumn}->format('Y-m'));

        return $this->monthLabels($start, $counts->map->count()->all());
    }

    private function monthlyAmountTrend($rows, string $dateColumn, string $amountColumn, Carbon $start): array
    {
        $amounts = $rows->groupBy(fn ($row) => $row->{$dateColumn}->format('Y-m'))
            ->map(fn ($items) => (float) $items->sum($amountColumn));

        return $this->monthLabels($start, $amounts->all(), 'Total Pencairan');
    }

    private function dualMonthlyTrend($requests, $disbursements, Carbon $start): array
    {
        $requestAmounts = $requests->groupBy(fn ($row) => $row->submitted_at->format('Y-m'))
            ->map(fn ($items) => (float) $items->sum('amount'));
        $disbursementAmounts = $disbursements->groupBy(fn ($row) => $row->transferred_at->format('Y-m'))
            ->map(fn ($items) => (float) $items->sum('transferred_amount'));

        $months = $this->monthKeys($start);

        return [
            'labels' => array_map(fn (string $key) => $this->monthLabel($key), $months),
            'series' => [
                ['name' => 'Nilai Pengajuan', 'values' => array_map(fn ($key) => (float) ($requestAmounts[$key] ?? 0), $months)],
                ['name' => 'Nilai Pencairan', 'values' => array_map(fn ($key) => (float) ($disbursementAmounts[$key] ?? 0), $months)],
            ],
        ];
    }

    private function monthLabels(Carbon $start, array $values, string $seriesName = 'Jumlah'): array
    {
        $months = $this->monthKeys($start);

        return [
            'labels' => array_map(fn (string $key) => $this->monthLabel($key), $months),
            'series' => [[
                'name' => $seriesName,
                'values' => array_map(fn ($key) => $values[$key] ?? 0, $months),
            ]],
        ];
    }

    private function monthKeys(Carbon $start): array
    {
        $keys = [];
        $cursor = $start->copy()->startOfMonth();
        $end = now()->startOfMonth();

        while ($cursor <= $end) {
            $keys[] = $cursor->format('Y-m');
            $cursor->addMonth();
        }

        return $keys;
    }

    private function monthLabel(string $key): string
    {
        return Carbon::createFromFormat('Y-m', $key)->locale('id')->translatedFormat('M Y');
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'draft' => 'Draft',
            'submitted' => 'Menunggu giliran',
            'returned' => 'Dikembalikan',
            'rejected' => 'Ditolak',
            'approved' => 'Disetujui',
            'completed' => 'Selesai dicairkan',
            default => ucfirst($status),
        };
    }

    private function statusTone(string $status): string
    {
        return match ($status) {
            'draft' => 'gray',
            'submitted' => 'amber',
            'returned' => 'orange',
            'rejected' => 'red',
            'approved' => 'green',
            'completed' => 'darkgreen',
            default => 'blue',
        };
    }

    private function actionLabel(string $action): string
    {
        return match ($action) {
            'approved' => 'Disetujui',
            'returned' => 'Dikembalikan',
            'rejected' => 'Ditolak',
            default => ucfirst($action),
        };
    }

    private function actionTone(string $action): string
    {
        return match ($action) {
            'approved' => 'green',
            'returned' => 'orange',
            'rejected' => 'red',
            default => 'blue',
        };
    }
}
