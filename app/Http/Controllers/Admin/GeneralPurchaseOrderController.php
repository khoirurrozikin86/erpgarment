<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Companies\Services\CompanyContext;
use App\Domain\Companies\Services\CompanyPdfBrandingService;
use App\Domain\Purchasing\Actions\CreateGeneralPurchaseOrderAction;
use App\Domain\Purchasing\Actions\IssuePurchaseOrderAction;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Support\PrintableDocumentPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GeneralPurchaseOrderController extends Controller
{
    public function index(CompanyContext $company): View
    {
        $orders = $this->orders($company)->with('supplier:id,name')
            ->latest('id')->paginate(25);

        return view('super.general-purchase-orders.index', compact('orders'));
    }

    public function create(): View
    {
        $suppliers = Supplier::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
        $products = Product::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']);
        $requestId = (string) Str::uuid();

        return view('super.general-purchase-orders.create', compact('suppliers', 'products', 'requestId'));
    }

    public function store(Request $request, CreateGeneralPurchaseOrderAction $create): RedirectResponse
    {
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'supplier_id' => ['required', 'integer', 'min:1'],
            'expected_delivery_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'payment_terms' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'items.*' => ['array:product_id,quantity,unit_price'],
            'items.*.product_id' => ['required', 'integer', 'min:1', 'distinct'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,4', 'between:0.0001,1000000'],
            'items.*.unit_price' => ['required', 'numeric', 'decimal:0,2', 'between:0,100000000'],
        ]);
        $order = $create($data, $request->user()->id);

        return to_route('super.general-purchase-orders.show', $order)->with('general_po_status', __('ui.general_purchase.saved'));
    }

    public function show(int $order, CompanyContext $company): View
    {
        $order = $this->orders($company)->with(['supplier', 'items.product.unit', 'goodsReceipts'])->findOrFail($order);

        return view('super.general-purchase-orders.show', compact('order'));
    }

    public function issue(int $order, CompanyContext $company, IssuePurchaseOrderAction $issue): RedirectResponse
    {
        $issue($this->orders($company)->findOrFail($order));

        return to_route('super.general-purchase-orders.show', $order)->with('general_po_status', __('ui.general_purchase.issued'));
    }

    public function pdf(int $order, CompanyContext $company, CompanyPdfBrandingService $branding): Response
    {
        $purchaseOrder = $this->orders($company)->with(['supplier', 'creator', 'items.product.unit'])->findOrFail($order);
        $filename = (Str::slug($purchaseOrder->number) ?: 'po-'.$purchaseOrder->id).'.pdf';

        return app(PrintableDocumentPdf::class)->loadView('super.purchase-orders.pdf', [...$branding->data(), 'purchaseOrder' => $purchaseOrder])
            ->setPaper('a4')->stream($filename);
    }

    private function orders(CompanyContext $company): \Illuminate\Database\Eloquent\Builder
    {
        return PurchaseOrder::query()->where('company_id', $company->id())->whereNull('purchase_request_id');
    }
}
