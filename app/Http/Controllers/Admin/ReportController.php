<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApprovalStage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportRequest;
use App\Reports\PaymentReport;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(ReportRequest $request): Response
    {
        $report = new PaymentReport($request->filters());
        $query = $report->query();
        $totals = $report->totals($query, PaymentReport::TYPES[$report->filters['type']][4]);
        $results = $query->paginate(20)->through(fn (object $row) => $report->format($row));

        return Inertia::render('Admin/Reports/Index', [
            'reports' => PaymentReport::TYPES,
            'filters' => $report->filters,
            'options' => Inertia::once(fn () => $this->options()),
            'results' => Arr::only($results->toArray(), ['data', 'current_page', 'last_page', 'from', 'to', 'total']),
            'totals' => $totals,
            'periodLabel' => $this->periodLabel($report),
        ]);
    }

    public function preview(ReportRequest $request): HttpResponse
    {
        return $this->pdf($request, 'inline');
    }

    public function download(ReportRequest $request): HttpResponse
    {
        return $this->pdf($request, 'attachment');
    }

    private function pdf(ReportRequest $request, string $disposition): HttpResponse
    {
        $report = new PaymentReport($request->filters());
        [, $title, $columns, , $sumKeys] = PaymentReport::TYPES[$report->filters['type']];
        $query = $report->query();
        $logo = base64_encode(file_get_contents(resource_path('views/reports/company-logo.jpeg')));
        $totals = $report->totals($query, $sumKeys);
        $rows = $query->cursor()->map(fn (object $row) => $report->format($row));

        $pdf = new Dompdf(new Options([
            'defaultFont' => 'DejaVu Sans',
            'isRemoteEnabled' => false,
            'isJavascriptEnabled' => false,
        ]));
        $pdf->setPaper('A4', count($columns) >= 7 ? 'landscape' : 'portrait');
        $pdf->loadHtml(view('reports.payment', [
            'title' => $title,
            'columns' => $columns,
            'rows' => $rows,
            'totals' => $totals,
            'periodLabel' => $this->periodLabel($report),
            'logo' => $logo,
        ])->render(), 'UTF-8');
        $pdf->render();
        $pdf->getCanvas()->page_script(function (int $page, int $pages, $canvas, $fonts): void {
            $label = "{$page} / {$pages}";
            $font = $fonts->getFont('DejaVu Sans', 'normal');
            $width = $fonts->getTextWidth($label, $font, 9);
            $canvas->text(($canvas->get_width() - $width) / 2, $canvas->get_height() - 31, $label, $font, 9);
        });

        $filename = 'laporan-'.$report->filters['type'].'-'.$report->end->toDateString().'.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function options(): array
    {
        $named = fn (string $table) => DB::table($table)->orderBy('name')->pluck('name', 'id')->all();

        return [
            'region' => $named('regions'),
            'project' => $named('projects'),
            'request_type' => $named('request_types'),
            'pm' => DB::table('users')->join('roles', 'roles.id', '=', 'users.role_id')
                ->where('roles.name', 'PM')->orderBy('users.name')->pluck('users.name', 'users.id')->all(),
            'reviewer' => DB::table('users')->whereIn('id', DB::table('approval_histories')->select('approver_id'))
                ->orderBy('name')->pluck('name', 'id')->all(),
            'status' => PaymentReport::STATUSES,
            'stage' => collect(ApprovalStage::cases())->mapWithKeys(fn (ApprovalStage $stage) => [$stage->value => $stage->roleName()])->all(),
            'decision' => PaymentReport::DECISIONS,
            'group' => ['day' => 'Harian', 'month' => 'Bulanan', 'year' => 'Tahunan'],
        ];
    }

    private function periodLabel(PaymentReport $report): string
    {
        $start = $report->start->locale('id')->translatedFormat('d F Y');
        $end = $report->end->locale('id')->translatedFormat('d F Y');

        return $start === $end ? $start : "{$start} – {$end}";
    }
}
