<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Queries\TrialBalanceQuery;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BalanceSheetController extends Controller
{
    public function index(Request $request, TrialBalanceQuery $query): View
    {
        $filters = $request->validate([
            'as_of' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $asOf = $filters['as_of'] ?? now()->toDateString();
        $rows = $query->report($asOf, $asOf)['rows'];

        $sections = ['asset' => [], 'liability' => [], 'equity' => []];
        $unclosedEarnings = 0;

        foreach ($rows as $row) {
            $debitNet = $row->amounts['closing_debit'] - $row->amounts['closing_credit'];

            if (in_array($row->account_type, ['revenue', 'expense'], true)) {
                $unclosedEarnings -= $debitNet;
                continue;
            }

            if ($debitNet != 0) {
                $sections[$row->account_type][] = [
                    'code' => $row->code,
                    'name' => $row->name,
                    'amount' => $row->account_type === 'asset' ? $debitNet : -$debitNet,
                ];
            }
        }

        $sections['equity'][] = [
            'code' => null,
            'name' => __('ui.balance_sheet.unclosed_earnings'),
            'amount' => round($unclosedEarnings, 2),
        ];

        $totals = array_map(fn ($accounts) => round(array_sum(array_column($accounts, 'amount')), 2), $sections);
        $liabilitiesAndEquity = round($totals['liability'] + $totals['equity'], 2);
        $difference = round($totals['asset'] - $liabilitiesAndEquity, 2);

        return view('super.balance-sheet.index', compact('asOf', 'sections', 'totals', 'liabilitiesAndEquity', 'difference'));
    }
}
