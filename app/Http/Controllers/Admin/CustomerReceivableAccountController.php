<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Services\CustomerReceivableAccountService;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerReceivableAccountController extends Controller
{
    public function index(Request $request, CustomerReceivableAccountService $service): View
    {
        $filters = $request->validate(['customer' => ['nullable', 'integer', 'min:1']]);
        $selected = $filters['customer'] ?? null;
        $mapping = $selected ? $service->mappings()->where('customer_id', $selected)->first() : null;
        $mappings = $service->mappings()->with(['customer:id,code,name', 'account:id,code,name,is_active'])
            ->orderBy('customer_id')->paginate(25)->withQueryString();
        $customers = Customer::query()->orderBy('name')->orderBy('id')->get(['id', 'code', 'name']);
        $accounts = $service->eligibleAccounts()->orderBy('code')->get(['id', 'code', 'name']);

        return view('super.customer-receivable-accounts.index', compact('selected', 'mapping', 'mappings', 'customers', 'accounts'));
    }

    public function store(Request $request, CustomerReceivableAccountService $service): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'chart_of_account_id' => ['present', 'nullable', 'integer', 'min:1'],
        ]);
        $account = isset($data['chart_of_account_id']) ? (int) $data['chart_of_account_id'] : null;
        $service->save((int) $data['customer_id'], $account, $request->user()->id);

        return to_route('super.customer-receivable-accounts.index', ['customer' => $data['customer_id']])
            ->with('customer_account_saved', __('ui.customer_receivable_account.saved'));
    }
}
