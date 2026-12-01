<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Inventory\Queries\InventoryReportQuery;
use App\Exports\InventoryReportExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StockFamilyTableRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class InventoryReportController extends Controller
{
    public function index(Request $request, InventoryReportQuery $query): View
    {
        [$fromDate, $toDate] = $this->period($request);
        $summary = $query->summary($fromDate, $toDate);

        return view('super.reports.inventory', compact('summary', 'fromDate', 'toDate'));
    }

    public function dt(StockFamilyTableRequest $request, InventoryReportQuery $query): JsonResponse
    {
        [$fromDate, $toDate] = $this->period($request);
        $inputs = $request->validated();
        $page = $query->page($fromDate, $toDate, $inputs['start'], $inputs['length'], trim($inputs['search']['value'] ?? ''));

        return response()->json([
            'draw' => (int) $inputs['draw'],
            'recordsTotal' => $page['total'],
            'recordsFiltered' => $page['filtered'],
            'data' => $page['rows'],
        ]);
    }

    public function export(Request $request)
    {
        [$fromDate, $toDate] = $this->period($request);
        return Excel::download(new InventoryReportExport($fromDate, $toDate), "laporan-inventory-{$fromDate}-{$toDate}.xlsx");
    }

    private function period(Request $request): array
    {
        $filters = $request->validate([
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $fromDate = $filters['from_date'] ?? now()->subMonthNoOverflow()->toDateString();
        $toDate = $filters['to_date'] ?? now()->toDateString();
        if ($fromDate > $toDate) {
            throw ValidationException::withMessages(['to_date' => 'Tanggal akhir harus sama atau setelah tanggal awal.']);
        }
        return [$fromDate, $toDate];
    }
}
