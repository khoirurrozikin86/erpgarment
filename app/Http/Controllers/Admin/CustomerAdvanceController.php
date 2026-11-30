<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Actions\ReceiveCustomerInvoicePaymentAction;
use App\Domain\Accounting\Services\CustomerAdvanceService;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerAdvanceController extends Controller
{
    public function index(CustomerAdvanceService $service, ReceiveCustomerInvoicePaymentAction $payments): View
    {
        $advances = $service->advances()->with('customer:id,code,name')->withSum('allocations as applied', 'amount')
            ->orderByDesc('received_date')->orderByDesc('id')->paginate(25);
        $customers = Customer::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
        $accounts = $payments->accounts()->orderBy('code')->get(['id', 'code', 'name']);
        $requestId = (string) Str::uuid();

        return view('super.customer-advances.index', compact('advances', 'customers', 'accounts', 'requestId'));
    }

    public function store(Request $request, CustomerAdvanceService $service): RedirectResponse
    {
        $data = $request->validate($this->amountRules() + [
            'customer_id' => ['required', 'integer', 'min:1'],
            'cash_bank_account_id' => ['required', 'integer', 'min:1'],
            'received_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'reference_number' => ['nullable', 'string', 'max:150'],
        ]);
        $service->receive($data, $request->user()->id);

        return to_route('super.customer-advances.index')->with('advance_saved', __('ui.customer_advance.saved'));
    }

    public function allocate(Request $request, int $invoice, CustomerAdvanceService $service): RedirectResponse
    {
        $data = $request->validate($this->amountRules() + [
            'customer_advance_id' => ['required', 'integer', 'min:1'],
            'allocated_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $service->allocate($invoice, $data, $request->user()->id);

        return to_route('super.customer-invoices.show', $invoice)->with('receipt_saved', __('ui.customer_advance.allocated'));
    }

    private function amountRules(): array
    {
        return [
            'request_id' => ['required', 'uuid'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:50000000000000'],
        ];
    }
}
