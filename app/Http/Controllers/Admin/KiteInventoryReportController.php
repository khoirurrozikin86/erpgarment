<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Companies\Services\CompanyContext;
use App\Domain\Customs\Queries\KiteInventoryReportQuery;
use App\Exports\KiteInventoryWorkbookExport;
use App\Exports\KiteInventoryReportExport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class KiteInventoryReportController extends Controller
{
    public function __invoke(Request $request, string $report, CompanyContext $company, KiteInventoryReportQuery $query)
    {
        abort_unless(in_array($report, KiteInventoryReportQuery::REPORTS, true), 404);
        $permission = $report === 'pemasukan-bahan-baku' ? 'purchase-report.view' : 'inventory-report.view';
        abort_unless($request->user()->canAny([$permission, 'bc-reports.view']), 403);

        $filters = $request->validate([
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $filters['from_date'] ??= now()->subMonthNoOverflow()->toDateString();
        $filters['to_date'] ??= now()->toDateString();

        if ($filters['from_date'] > $filters['to_date']) {
            throw ValidationException::withMessages(['to_date' => __('bc_reports.the_end_date_must_be_on_or_after_the_start_date')]);
        }

        $exportAll = $request->boolean('export_all');
        $canExportAll = $request->user()->can('bc-reports.view')
            || ($request->user()->can('purchase-report.view') && $request->user()->can('inventory-report.view'));

        if ($exportAll || $request->boolean('export')) {
            abort_if($exportAll && ! $canExportAll, 403);

            $companyId = $company->id();

            return Excel::download(
                $exportAll ? new KiteInventoryWorkbookExport($query, $companyId, $filters) : new KiteInventoryReportExport($query, $report, $companyId, $filters),
                'laporan-kite-'.($exportAll ? 'semua' : $report)."-{$filters['from_date']}-{$filters['to_date']}.xlsx",
            );
        }

        $rows = $query->rows($report, $company->id(), $filters);
        $title = __('kite_reports.title', ['report' => __('kite_reports.reports.'.$report)]);

        return view('super.reports.kite', compact('report', 'title', 'filters', 'rows', 'canExportAll'));
    }
}
