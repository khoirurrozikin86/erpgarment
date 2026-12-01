<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Queries\TrialBalanceQuery;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TrialBalanceController extends Controller
{
    public function index(Request $request, TrialBalanceQuery $query): View
    {
        $filters = $request->validate([
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $toDate = $filters['to_date'] ?? now()->toDateString();
        $fromDate = $filters['from_date'] ?? Carbon::parse($toDate)->subMonthNoOverflow()->toDateString();

        if ($fromDate > $toDate) {
            throw ValidationException::withMessages(['to_date' => __('ui.general_ledger.invalid_date_range')]);
        }

        return view('super.trial-balance.index', [
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            ...$query->report($fromDate, $toDate),
        ]);
    }
}
