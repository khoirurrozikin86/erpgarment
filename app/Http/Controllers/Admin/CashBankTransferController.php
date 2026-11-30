<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Actions\TransferCashBankAction;
use App\Domain\Accounting\Queries\CashBankQuery;
use App\Domain\Companies\Services\CompanyContext;
use App\Http\Controllers\Controller;
use App\Models\CashBankTransfer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CashBankTransferController extends Controller
{
    public function index(CompanyContext $company, CashBankQuery $cashBank): View
    {
        $transfers = CashBankTransfer::query()->where('company_id', $company->id())
            ->with(['fromAccount:id,code,name', 'toAccount:id,code,name', 'journal:id,number'])
            ->orderByDesc('transfer_date')->orderByDesc('id')->paginate(25);
        $accounts = $cashBank->activeAccounts();
        $requestId = (string) Str::uuid();

        return view('super.cash-bank-transfers.index', compact('transfers', 'accounts', 'requestId'));
    }

    public function store(Request $request, TransferCashBankAction $transfer): RedirectResponse
    {
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'from_account_id' => ['required', 'integer', 'min:1'],
            'to_account_id' => ['required', 'integer', 'min:1', 'different:from_account_id'],
            'transfer_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:50000000000000'],
            'reference_number' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $transfer($data, $request->user()->id);

        return to_route('super.cash-bank-transfers.index')->with('transfer_saved', __('ui.cash_bank_transfer.saved'));
    }
}
