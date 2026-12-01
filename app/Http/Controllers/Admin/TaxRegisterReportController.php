<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Queries\TaxRegisterReportQuery;
use App\Exports\TaxRegisterReportExport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TaxRegisterReportController extends Controller
{
    public function index(Request $request, TaxRegisterReportQuery $report): View
    {
        [$fromDate, $toDate] = $this->dates($request);
        $query = $report->entries($fromDate, $toDate);
        $totals = (clone $query)->select('kind')
            ->selectRaw('COUNT(*) as invoice_count, SUM(tax_base) as tax_base, SUM(tax_amount) as tax_amount')
            ->groupBy('kind')->get()->keyBy('kind');
        $entries = $query->orderByDesc('tax_date')->orderBy('kind')->orderByDesc('id')->paginate(25)->withQueryString();

        return view('super.reports.tax-register', compact('entries', 'totals', 'fromDate', 'toDate'));
    }

    public function export(Request $request, TaxRegisterReportQuery $report): BinaryFileResponse
    {
        [$from, $to] = $this->dates($request);

        return Excel::download(new TaxRegisterReportExport($report, $from, $to), "register-pajak-{$from}-{$to}.xlsx");
    }

    private function dates(Request $request): array
    {
        $data = $request->validate([
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $to = $data['to_date'] ?? today()->toDateString();
        $from = $data['from_date'] ?? Carbon::parse($to)->subMonthNoOverflow()->toDateString();
        if ($from > $to) {
            throw ValidationException::withMessages(['to_date' => __('ui.modules.date_end_invalid')]);
        }

        return [$from, $to];
    }
}
