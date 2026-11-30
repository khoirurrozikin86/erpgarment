<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Queries\AccountsPayableQuery;
use App\Domain\Accounting\Queries\CashBankQuery;
use App\Domain\Accounting\Services\SupplierAdvanceService;
use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SupplierAdvanceController extends Controller
{
    public function index(SupplierAdvanceService $service, CashBankQuery $cashBank): View
    {
        $advances = $service->advances()->with('supplier:id,code,name')->withSum('allocations as applied', 'amount')
            ->orderByDesc('paid_date')->orderByDesc('id')->paginate(25);
        $suppliers = Supplier::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
        $accounts = $cashBank->activeAccounts();
        $requestId = (string) Str::uuid();

        return view('super.supplier-advances.index', compact('advances', 'suppliers', 'accounts', 'requestId'));
    }

    public function store(Request $request, SupplierAdvanceService $service): RedirectResponse
    {
        $data = $request->validate($this->amountRules() + [
            'supplier_id' => ['required', 'integer', 'min:1'],
            'cash_bank_account_id' => ['required', 'integer', 'min:1'],
            'paid_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'reference_number' => ['nullable', 'string', 'max:150'],
        ]);
        $service->pay($data, $request->user()->id);

        return to_route('super.supplier-advances.index')->with('advance_saved', __('ui.supplier_advance.saved'));
    }

    public function show(Request $request, int $advance, SupplierAdvanceService $service, AccountsPayableQuery $payables): View
    {
        $advance = $service->advances()->with(['supplier', 'allocations' => fn ($query) => $query
            ->with('receipt:id,number')->orderByDesc('allocated_date')->orderByDesc('id')])->findOrFail($advance);
        $remaining = round($advance->amount - $advance->allocations->sum('amount'), 2);
        $receipts = $remaining > 0 && $request->user()->can('supplier-advance.allocate')
            ? $payables->receipts()->whereIn('goods_receipts.id', $service->payableReceipts()->select('id'))
                ->where('supplier_id', $advance->supplier_id)->get()->map(function ($receipt) {
                    $receipt->remaining = round(($receipt->receipt_amount ?? 0) - ($receipt->returned_amount ?? 0)
                        - ($receipt->paid_amount ?? 0) - ($receipt->advance_amount ?? 0), 2);
                    return $receipt;
                })->filter(fn ($receipt) => $receipt->remaining > 0)
            : collect();
        $requestId = (string) Str::uuid();

        return view('super.supplier-advances.show', compact('advance', 'remaining', 'receipts', 'requestId'));
    }

    public function allocate(Request $request, int $advance, SupplierAdvanceService $service): RedirectResponse
    {
        $data = $request->validate($this->amountRules() + [
            'goods_receipt_id' => ['required', 'integer', 'min:1'],
            'allocated_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $service->allocate($advance, $data, $request->user()->id);

        return to_route('super.supplier-advances.show', $advance)->with('advance_saved', __('ui.supplier_advance.allocated'));
    }

    private function amountRules(): array
    {
        return [
            'request_id' => ['required', 'uuid'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:50000000000000'],
        ];
    }
}
