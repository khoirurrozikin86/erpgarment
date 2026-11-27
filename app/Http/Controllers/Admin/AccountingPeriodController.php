<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Services\AccountingPeriodLock;
use App\Domain\Accounting\Services\CloseAccountingPeriod;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountingPeriodController extends Controller
{
    public function index(AccountingPeriodLock $lock): View
    {
        $history = $lock->closures()->with('journals')->orderByDesc('id')->get();
        $latest = $history->whereNull('reopened_at')->sortByDesc('closed_through')->first();
        $suggestedYear = $latest ? $latest->closed_through->year + 1 : now()->year - 1;

        return view('super.accounting-periods.index', compact('history', 'latest', 'suggestedYear'));
    }

    public function close(Request $request, CloseAccountingPeriod $periods): RedirectResponse
    {
        $data = $request->validate(['year' => ['required', 'integer', 'min:1900', 'max:' . (now()->year - 1)]]);
        $periods->close((int) $data['year'], $request->user()->id);

        return to_route('super.accounting-periods.index')->with('period_status', __('ui.accounting_period.closed'));
    }

    public function reopen(Request $request, int $closure, CloseAccountingPeriod $periods): RedirectResponse
    {
        $periods->reopen($closure, $request->user()->id);

        return to_route('super.accounting-periods.index')->with('period_status', __('ui.accounting_period.reopened'));
    }
}
