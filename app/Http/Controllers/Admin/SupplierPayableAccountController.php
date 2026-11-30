<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Services\SupplierPayableAccountService;
use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierPayableAccountController extends Controller
{
    public function index(Request $request, SupplierPayableAccountService $service): View
    {
        $filters = $request->validate(['supplier' => ['nullable', 'integer', 'min:1']]);
        $selected = $filters['supplier'] ?? null;
        $mapping = $selected ? $service->mappings()->where('supplier_id', $selected)->first() : null;
        $mappings = $service->mappings()->with(['supplier:id,code,name', 'account:id,code,name,is_active'])
            ->orderBy('supplier_id')->paginate(25)->withQueryString();
        $suppliers = Supplier::query()->orderBy('name')->orderBy('id')->get(['id', 'code', 'name']);
        $accounts = $service->eligibleAccounts()->orderBy('code')->get(['id', 'code', 'name']);

        return view('super.supplier-payable-accounts.index', compact('selected', 'mapping', 'mappings', 'suppliers', 'accounts'));
    }

    public function store(Request $request, SupplierPayableAccountService $service): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'chart_of_account_id' => ['present', 'nullable', 'integer', 'min:1'],
        ]);
        $account = isset($data['chart_of_account_id']) ? (int) $data['chart_of_account_id'] : null;
        $service->save((int) $data['supplier_id'], $account, $request->user()->id);

        return to_route('super.supplier-payable-accounts.index', ['supplier' => $data['supplier_id']])
            ->with('supplier_account_saved', __('ui.supplier_payable_account.saved'));
    }
}
