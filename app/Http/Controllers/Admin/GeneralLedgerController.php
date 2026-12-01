<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Queries\GeneralLedgerQuery;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GeneralLedgerController extends Controller
{
    public function index(Request $request, GeneralLedgerQuery $query): View
    {
        $filters = $request->validate([
            'account_id' => ['nullable', 'integer', 'min:1'],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $today = now();
        $toDate = $filters['to_date'] ?? $today->toDateString();
        $fromDate = $filters['from_date'] ?? Carbon::parse($toDate)->subMonthNoOverflow()->toDateString();

        if ($fromDate > $toDate) {
            throw ValidationException::withMessages(['to_date' => __('ui.general_ledger.invalid_date_range')]);
        }

        $accounts = $query->accounts();
        $account = $accounts->find($filters['account_id'] ?? null);

        if (isset($filters['account_id']) && !$account) {
            throw ValidationException::withMessages(['account_id' => __('ui.general_ledger.invalid_account')]);
        }

        $report = $account ? $query->report($account, $fromDate, $toDate) : null;

        return view('super.general-ledger.index', compact('accounts', 'account', 'fromDate', 'toDate', 'report'));
    }
}
