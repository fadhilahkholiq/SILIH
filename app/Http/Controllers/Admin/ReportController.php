<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\OrganizationSettingsService;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly OrganizationSettingsService $orgSettings,
    ) {}

    public function index(): Response
    {
        abort_unless(auth()->user()?->can('reports.view'), 403);

        return Inertia::render('Admin/Reports/Index', [
            'summary' => $this->reports->summary(),
        ]);
    }

    public function exportCsv(Request $request, string $type): SymfonyResponse
    {
        abort_unless($request->user()?->can('reports.view'), 403);

        $rows = $this->resolveReportRows($type);
        $tempPath = tempnam(sys_get_temp_dir(), 'silih_csv_');

        if ($tempPath === false) {
            abort(500);
        }

        $csvPath = $tempPath.'.csv';
        @unlink($tempPath);

        $writer = SimpleExcelWriter::create($csvPath, 'csv');
        if ($rows !== []) {
            $writer->addRows($rows);
        }
        $writer->close();

        return response()->download($csvPath, "silih-report-{$type}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ])->deleteFileAfterSend(true);
    }

    public function exportPdf(Request $request, string $type): SymfonyResponse
    {
        abort_unless($request->user()?->can('reports.view'), 403);

        $rows = $this->resolveReportRows($type);
        $headers = $rows !== [] ? array_keys($rows[0]) : ['Info'];

        $pdf = Pdf::loadView('pdf.report', [
            'title' => __("reports.type_{$type}"),
            'org' => $this->orgSettings->all(),
            'headers' => $headers,
            'rows' => array_map('array_values', $rows),
        ])->setPaper('a4', 'landscape');

        return $pdf->download("silih-report-{$type}.pdf");
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function resolveReportRows(string $type): array
    {
        return match ($type) {
            'utilized' => $this->reports->mostUtilizedAssets(),
            'monthly' => $this->reports->monthlyLendingVolume(),
            'conditions' => $this->reports->conditionBreakdown(),
            'overdue' => $this->reports->overdueHistory(),
            default => abort(404),
        };
    }
}
