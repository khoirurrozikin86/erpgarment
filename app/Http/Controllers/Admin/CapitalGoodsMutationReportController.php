<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Inventory\Queries\CapitalGoodsMutationReportQuery;
use App\Exports\CapitalGoodsMutationReportExport;
use App\Http\Controllers\Controller;
use App\Domain\Companies\Services\CompanyContext;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class CapitalGoodsMutationReportController extends Controller
{
    private function filters(Request $request): array
    {
        $filters = $request->validate([
            'from_date' => ['nullable', 'date_format:Y-m-d'], 'to_date' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:100'], 'per_page' => ['nullable', 'integer', 'in:10,25,50,100'],
        ]);
        $filters['from_date'] ??= now()->subMonthNoOverflow()->toDateString();
        $filters['to_date'] ??= now()->toDateString();
        if ($filters['from_date'] > $filters['to_date']) throw ValidationException::withMessages(['to_date' => __('bc_reports.the_end_date_must_be_on_or_after_the_start_date')]);
        $filters['_company_id'] = app(CompanyContext::class)->id();
        return $filters;
    }

    public function index(Request $request, CapitalGoodsMutationReportQuery $query)
    {
        $filters = $this->filters(new Request($request->except(['search'])));
        if ($request->ajax()) {
            return app(\App\Domain\Customs\Queries\BcReportDataTable::class)->response(
                $request, $filters, 'capital-goods-mutation', fn (array $filters) => $query->builder($filters)
            );
        }
        return view('super.reports.capital-goods-mutation', compact('filters'));
    }

    public function export(Request $request)
    {
        return Excel::download(new CapitalGoodsMutationReportExport($this->filters($request)), 'laporan-mutasi-barang-modal.xlsx');
    }
}
