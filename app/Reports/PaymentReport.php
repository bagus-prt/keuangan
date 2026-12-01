<?php

namespace App\Reports;

use App\Enums\ApprovalStage;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PaymentReport
{
    public const TYPES = [
        'requests' => ['Seluruh Pengajuan', 'Laporan Seluruh Pengajuan Pembayaran Operasional Proyek', ['date' => 'Tanggal Pengajuan', 'pm' => 'Nama PM', 'region' => 'Regional', 'project' => 'Proyek', 'request_type' => 'Jenis Pengajuan', 'submitted' => 'Nominal Pengajuan', 'status' => 'Status'], ['region', 'project', 'request_type', 'pm', 'status'], ['submitted']],
        'types' => ['Jenis Pengajuan', 'Laporan Pengajuan Pembayaran Berdasarkan Jenis Pengajuan', ['request_type' => 'Jenis Pengajuan', 'count' => 'Jumlah Pengajuan', 'submitted' => 'Total Diajukan', 'approved' => 'Total Disetujui', 'transferred' => 'Total Dicairkan'], ['region', 'project', 'request_type', 'pm', 'status'], ['count', 'submitted', 'approved', 'transferred']],
        'pm' => ['Project Manager', 'Laporan Pengajuan Pembayaran Berdasarkan Project Manager (PM)', ['pm' => 'Nama PM', 'region' => 'Regional', 'count' => 'Jumlah Pengajuan', 'submitted' => 'Total Diajukan', 'approved' => 'Total Disetujui', 'transferred' => 'Total Dicairkan'], ['region', 'project', 'request_type', 'pm', 'status'], ['count', 'submitted', 'approved', 'transferred']],
        'approvals' => ['Persetujuan', 'Laporan Status dan Riwayat Persetujuan Pengajuan', ['date' => 'Tanggal dan Waktu', 'number' => 'Nomor Pengajuan', 'pm' => 'Nama PM', 'project' => 'Proyek', 'reviewer' => 'Pemeriksa', 'stage' => 'Tahap', 'cycle' => 'Siklus', 'decision' => 'Keputusan', 'notes' => 'Catatan'], ['region', 'project', 'pm', 'stage', 'reviewer', 'decision'], []],
        'disbursements' => ['Pencairan', 'Laporan Realisasi Pencairan Dana', ['date' => 'Tanggal Transfer', 'pm' => 'Nama PM', 'region' => 'Regional', 'project' => 'Proyek', 'request_type' => 'Jenis Pengajuan', 'recipient' => 'Penerima', 'transferred' => 'Nominal Pencairan'], ['region', 'project', 'request_type', 'pm'], ['transferred']],
        'summary' => ['Rekap Keuangan', 'Laporan Rekapitulasi Keuangan Berdasarkan Periode', ['period' => 'Periode', 'count' => 'Jumlah Pengajuan', 'submitted' => 'Total Diajukan', 'approved' => 'Total Disetujui', 'transferred' => 'Total Dicairkan'], ['region', 'project', 'request_type', 'pm', 'group'], ['count', 'submitted', 'approved', 'transferred']],
    ];

    public const STATUSES = [
        'submitted' => 'Dalam Proses', 'returned' => 'Dikembalikan', 'rejected' => 'Ditolak',
        'approved' => 'Disetujui', 'completed' => 'Selesai Dicairkan',
    ];

    public const DECISIONS = ['approved' => 'Disetujui', 'returned' => 'Dikembalikan', 'rejected' => 'Ditolak'];

    private const FILTER_COLUMNS = ['region' => 'p.region_id', 'project' => 'p.project_id', 'request_type' => 'p.request_type_id', 'pm' => 'p.user_id', 'status' => 'p.status'];

    public function __construct(public array $filters)
    {
        $today = CarbonImmutable::today();
        [$this->start, $this->end] = match ($filters['period']) {
            'today' => [$today, $today],
            'previous' => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()->startOfDay()],
            '3months' => [$today->startOfMonth()->subMonths(2), $today],
            '6months' => [$today->startOfMonth()->subMonths(5), $today],
            'year' => [$today->startOfYear(), $today],
            'custom' => [CarbonImmutable::parse($filters['start']), CarbonImmutable::parse($filters['end'])],
            default => [$today->startOfMonth(), $today],
        };
    }

    public readonly CarbonImmutable $start;

    public readonly CarbonImmutable $end;

    public function query(): Builder
    {
        return match ($this->filters['type']) {
            'types', 'pm' => $this->cohort(),
            'approvals' => $this->approvals(),
            'disbursements' => $this->disbursements(),
            'summary' => $this->summary(),
            default => $this->requests(),
        };
    }

    public function totals(Builder $query, array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        $totals = DB::query()->fromSub((clone $query)->reorder(), 'report_rows')
            ->selectRaw(implode(', ', array_map(
                fn (string $key) => 'COALESCE(SUM('.DB::getQueryGrammar()->wrap($key).'), 0) as '.DB::getQueryGrammar()->wrap($key),
                $keys,
            )))->first();

        return (array) $totals;
    }

    public function format(object $row): array
    {
        $values = (array) $row;
        if (isset($values['date'])) {
            $date = CarbonImmutable::parse($values['date'])->locale('id');
            $values['date'] = $date->translatedFormat($this->filters['type'] === 'approvals' ? 'd M Y H:i' : 'd M Y');
        }
        if (isset($values['period'])) {
            $date = CarbonImmutable::parse(match ($this->filters['group']) {
                'day' => $values['period'],
                'year' => $values['period'].'-01-01',
                default => $values['period'].'-01',
            })->locale('id');
            $values['period'] = $date->translatedFormat(match ($this->filters['group']) {
                'day' => 'd M Y', 'year' => 'Y', default => 'F Y',
            });
        }
        if (isset($values['status'])) {
            $values['status'] = self::STATUSES[$values['status']] ?? $values['status'];
        }
        if (isset($values['stage'])) {
            $values['stage'] = ApprovalStage::tryFrom($values['stage'])?->roleName() ?? $values['stage'];
        }
        if (isset($values['decision'])) {
            $values['decision'] = self::DECISIONS[$values['decision']] ?? $values['decision'];
        }

        return $values;
    }

    private function base(): Builder
    {
        $query = DB::table('payment_requests as p');
        foreach (self::FILTER_COLUMNS as $filter => $column) {
            if (isset($this->filters[$filter])) {
                $query->where($column, $this->filters[$filter]);
            }
        }

        return $query;
    }

    private function inPeriod(Builder $query, string $column): Builder
    {
        return $query->where($column, '>=', $this->start)->where($column, '<', $this->end->addDay());
    }

    private function submitted(): Builder
    {
        return $this->inPeriod($this->base()->where('p.status', '!=', 'draft'), 'p.submitted_at');
    }

    private function names(Builder $query): Builder
    {
        return $query->leftJoin('users as pm', 'pm.id', '=', 'p.user_id')
            ->leftJoin('regions as r', 'r.id', '=', 'p.region_id')
            ->leftJoin('projects as j', 'j.id', '=', 'p.project_id')
            ->leftJoin('request_types as t', 't.id', '=', 'p.request_type_id');
    }

    private function requests(): Builder
    {
        return $this->names($this->submitted())
            ->select('p.submitted_at as date', 'pm.name as pm', 'r.name as region', 'j.name as project', 't.name as request_type', 'p.amount as submitted', 'p.status')
            ->orderByDesc('p.submitted_at')->orderByDesc('p.id');
    }

    private function finalDecisions(): Builder
    {
        return DB::table('approval_histories')->select('payment_request_id', 'cycle_number')
            ->selectRaw('MIN(acted_at) as approved_at')
            ->where('stage', ApprovalStage::Owner->value)->where('action', 'approved')
            ->groupBy('payment_request_id', 'cycle_number');
    }

    private function joinFinalDecisions(Builder $query, bool $optional = false): Builder
    {
        return $query->joinSub($this->finalDecisions(), 'a', function ($join) {
            $join->on('a.payment_request_id', '=', 'p.id')
                ->on('a.cycle_number', '=', 'p.submission_cycle')
                ->whereIn('p.status', ['approved', 'completed']);
        }, type: $optional ? 'left' : 'inner');
    }

    private function cohort(): Builder
    {
        $transfers = DB::table('disbursements')->select('payment_request_id')
            ->selectRaw('SUM(transferred_amount) as transferred')
            ->where('transferred_at', '<=', now())->groupBy('payment_request_id');

        $query = $this->joinFinalDecisions($this->submitted(), optional: true)
            ->leftJoinSub($transfers, 'd', 'd.payment_request_id', '=', 'p.id')
            ->selectRaw('COUNT(*) as count, SUM(p.amount) as submitted, SUM(CASE WHEN a.approved_at <= ? THEN p.amount ELSE 0 END) as approved, COALESCE(SUM(d.transferred), 0) as transferred', [now()]);

        if ($this->filters['type'] === 'types') {
            return $query->leftJoin('request_types as t', 't.id', '=', 'p.request_type_id')->addSelect('t.name as request_type')
                ->groupBy('p.request_type_id', 't.name')->orderBy('t.name')->orderBy('p.request_type_id');
        }

        return $query->leftJoin('users as pm', 'pm.id', '=', 'p.user_id')->leftJoin('regions as r', 'r.id', '=', 'p.region_id')
            ->addSelect('pm.name as pm', 'r.name as region')->groupBy('p.user_id', 'p.region_id', 'pm.name', 'r.name')
            ->orderBy('pm.name')->orderBy('r.name')->orderBy('p.user_id')->orderBy('p.region_id');
    }

    private function approvals(): Builder
    {
        $query = $this->base()->join('approval_histories as a', 'a.payment_request_id', '=', 'p.id')
            ->leftJoin('users as pm', 'pm.id', '=', 'p.user_id')
            ->leftJoin('users as u', 'u.id', '=', 'a.approver_id')
            ->leftJoin('projects as j', 'j.id', '=', 'p.project_id');

        foreach (['stage' => 'a.stage', 'reviewer' => 'a.approver_id', 'decision' => 'a.action'] as $filter => $column) {
            if (isset($this->filters[$filter])) {
                $query->where($column, $this->filters[$filter]);
            }
        }

        return $this->inPeriod($query, 'a.acted_at')
            ->select('a.acted_at as date', 'p.request_number as number', 'pm.name as pm', 'j.name as project', 'u.name as reviewer', 'a.stage', 'a.cycle_number as cycle', 'a.action as decision', 'a.notes')
            ->orderByDesc('a.acted_at')->orderByDesc('a.id');
    }

    private function disbursements(): Builder
    {
        return $this->inPeriod($this->names($this->base())->join('disbursements as d', 'd.payment_request_id', '=', 'p.id'), 'd.transferred_at')
            ->select('d.transferred_at as date', 'pm.name as pm', 'r.name as region', 'j.name as project', 't.name as request_type', 'p.recipient_name as recipient', 'd.transferred_amount as transferred')
            ->orderByDesc('d.transferred_at')->orderByDesc('d.id');
    }

    private function summary(): Builder
    {
        $length = ['day' => 10, 'month' => 7, 'year' => 4][$this->filters['group']];
        $submitted = $this->submitted()
            ->selectRaw("SUBSTR(p.submitted_at, 1, {$length}) as period, 1 as count, p.amount as submitted, 0 as approved, 0 as transferred");
        $approved = $this->inPeriod($this->joinFinalDecisions($this->base()), 'a.approved_at')
            ->selectRaw("SUBSTR(a.approved_at, 1, {$length}) as period, 0 as count, 0 as submitted, p.amount as approved, 0 as transferred");
        $transferred = $this->inPeriod($this->base()->join('disbursements as d', 'd.payment_request_id', '=', 'p.id'), 'd.transferred_at')
            ->selectRaw("SUBSTR(d.transferred_at, 1, {$length}) as period, 0 as count, 0 as submitted, 0 as approved, d.transferred_amount as transferred");

        return DB::query()->fromSub($submitted->unionAll($approved)->unionAll($transferred), 'events')
            ->selectRaw('period, SUM(count) as count, SUM(submitted) as submitted, SUM(approved) as approved, SUM(transferred) as transferred')
            ->groupBy('period')->orderBy('period');
    }
}
