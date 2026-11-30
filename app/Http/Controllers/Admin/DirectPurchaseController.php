<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Companies\Services\CompanyContext;
use App\Domain\Purchasing\Actions\CreateDirectPurchaseReceiptAction;
use App\Http\Controllers\Controller;
use App\Models\GoodsReceipt;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DirectPurchaseController extends Controller
{
    public function index(CompanyContext $company): View
    {
        $receipts = GoodsReceipt::query()->where('company_id', $company->id())->whereNull('purchase_order_id')
            ->with('supplier:id,name')->withSum('items', 'line_total')->orderByDesc('received_at')->orderByDesc('id')->paginate(25);

        return view('super.direct-purchases.index', compact('receipts'));
    }

    public function create(): View
    {
        $suppliers = Supplier::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
        $products = Product::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name', 'track_stock']);

        return view('super.direct-purchases.create', compact('suppliers', 'products'));
    }

    public function store(Request $request, CreateDirectPurchaseReceiptAction $create): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'min:1'],
            'received_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'invoice_number' => ['required', 'string', 'max:100'],
            'invoice_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'items.*' => ['array:product_id,quantity,unit_price,lot_number'],
            'items.*.product_id' => ['required', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,4', 'between:0.0001,1000000'],
            'items.*.unit_price' => ['required', 'numeric', 'decimal:0,2', 'between:0,100000000'],
            'items.*.lot_number' => ['nullable', 'string', 'max:100'],
        ]);
        $receipt = $create($data, $request->user()->id);

        return to_route('super.direct-purchases.index')->with('direct_purchase_saved', __('ui.direct_purchase.saved', ['number' => $receipt->number]));
    }
}
