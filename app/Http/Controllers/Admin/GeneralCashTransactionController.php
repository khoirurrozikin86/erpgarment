<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Queries\CashBankQuery;
use App\Domain\Accounting\Services\CashBankService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GeneralCashTransactionController extends Controller
{
    public function index(string $direction, CashBankQuery $query): View
    {
        $transactions = $query->manualTransactions($direction)->paginate(25);
        $accounts = $query->activeAccounts();
        $counterAccounts = $query->activeTransactionChartAccounts();
        $requestId = (string) Str::uuid();

        return view('super.general-cash-transactions.index', compact('direction', 'transactions', 'accounts', 'counterAccounts', 'requestId'));
    }

    public function store(Request $request, string $direction, CashBankService $service): RedirectResponse
    {
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'cash_bank_account_id' => ['required', 'integer', 'min:1'],
            'counter_chart_account_id' => ['required', 'integer', 'min:1'],
            'transaction_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:50000000000000'],
            'description' => ['required', 'string', 'max:255'],
            'reference_number' => ['nullable', 'string', 'max:150'],
        ]);
        $service->recordTransaction($data + ['direction' => $direction], $request->user()->id);

        return to_route('super.general-cash-transactions.index', $direction)
            ->with('general_cash_saved', __('ui.modules.cash_transaction_saved'));
    }
}
