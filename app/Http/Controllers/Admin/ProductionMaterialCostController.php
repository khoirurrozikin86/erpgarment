<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Queries\ProductionMaterialCostQuery;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductionMaterialCostController extends Controller
{
    public function index(Request $request, ProductionMaterialCostQuery $report): View
    {
        $filters = $request->validate([
            'mo' => ['nullable', 'string', 'max:100'],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from_date') ? ['after_or_equal:from_date'] : [])],
        ]);
        $orders = $report->orders()->select('number')->selectRaw('MAX(po_date) as latest_date')
            ->groupBy('number')->orderByDesc('latest_date')->orderBy('number')->get();
        $fromDate = $filters['from_date'] ?? null;
        $toDate = $filters['to_date'] ?? null;
        if (! array_key_exists('from_date', $filters) && ! array_key_exists('to_date', $filters)) {
            $today = now();
            $toDate = $today->toDateString();
            $fromDate = $today->subMonthNoOverflow()->toDateString();
        }
        $number = $filters['mo'] ?? null;
        $order = $number === null ? null : $report->orders()->where('number', $number)->orderBy('id')->firstOrFail(['id', 'number', 'buyer_po_number']);
        $entries = null;
        $total = 0;
        if ($order) {
            $query = $report->entries($order->number, $fromDate, $toDate);
            $total = (clone $query)->sum('movement.cost_amount');
            $entries = $query->orderBy('mis.issue_date')->orderBy('mis.id')->orderBy('movement.id')->paginate(25)->withQueryString();
        }

        return view('super.reports.production-material-cost', compact('orders', 'order', 'entries', 'total', 'fromDate', 'toDate'));
    }
}
