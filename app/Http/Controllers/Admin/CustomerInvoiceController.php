<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Actions\IssueCustomerInvoiceAction;
use App\Domain\Accounting\Actions\ReceiveCustomerInvoicePaymentAction;
use App\Domain\Accounting\Actions\RecordCashSaleAction;
use App\Domain\Accounting\Queries\CustomerInvoiceShipmentQuery;
use App\Domain\Accounting\Queries\CashBankQuery;
use App\Domain\Accounting\Services\CustomerAdvanceService;
use App\Domain\Accounting\Services\ExchangeRateService;
use App\Domain\Companies\Services\CompanyContext;
use App\Domain\Companies\Services\CompanyPdfBrandingService;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceReceipt;
use App\Models\CustomerAdvanceAllocation;
use App\Models\GoodsSentNote;
use App\Models\Product;
use App\Support\PrintableDocumentPdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerInvoiceController extends Controller
{
    public function index(Request $request, CompanyContext $company): View
    {
        return $this->invoiceList($request, $company, false);
    }

    public function cashIndex(Request $request, CompanyContext $company): View
    {
        return $this->invoiceList($request, $company, true);
    }

    private function invoiceList(Request $request, CompanyContext $company, bool $cashSale): View
    {
        $filters = $request->validate([
            'as_of' => ['nullable', 'date_format:Y-m-d'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
        ]);
        $asOf = $filters['as_of'] ?? today()->toDateString();
        $customerId = $filters['customer_id'] ?? null;
        $customers = Customer::query()->orderBy('name')->get(['id', 'code', 'name']);
        $query = CustomerInvoice::query()
            ->where('company_id', $company->id())
            ->when($cashSale, fn ($query) => $query->where('is_cash_sale', true))
            ->where('invoice_date', '<=', $asOf)
            ->when($customerId, fn ($query) => $query->where('customer_id', $customerId));

        $paid = CustomerInvoiceReceipt::query()->whereIn('customer_invoice_id', (clone $query)->select('id'))
            ->where('payment_date', '<=', $asOf)->sum('amount');
        $applied = CustomerAdvanceAllocation::query()->whereIn('customer_invoice_id', (clone $query)->select('id'))
            ->where('allocated_date', '<=', $asOf)->sum('amount');
        $balance = $cashSale ? round((float) $paid, 2) : round((clone $query)->sum('total') - $paid - $applied, 2);
        $invoices = $query->with('customer:id,code,name')
            ->withSum(['receipts as paid' => fn ($receipts) => $receipts->where('payment_date', '<=', $asOf)], 'amount')
            ->withSum(['advanceAllocations as advance_paid' => fn ($allocations) => $allocations->where('allocated_date', '<=', $asOf)], 'amount')
            ->orderBy('due_date')->orderBy('id')->paginate(25)->withQueryString();

        return view('super.customer-invoices.index', compact('asOf', 'customerId', 'customers', 'balance', 'invoices', 'cashSale'));
    }

    public function create(CompanyContext $company): View
    {
        return $this->invoiceForm($company, false);
    }

    public function createCash(CompanyContext $company): View
    {
        return $this->invoiceForm($company, true);
    }

    private function invoiceForm(CompanyContext $company, bool $cashSale): View
    {
        $customers = Customer::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
        $shipments = GoodsSentNote::query()->where('company_id', $company->id())->whereNotNull('approved_at')
            ->whereHas('items', fn ($query) => $query->whereNotNull('customer_id'))
            ->with('items:id,goods_sent_note_id,customer_id')
            ->orderByDesc('sent_date')->orderByDesc('id')->get(['id', 'number', 'sent_date']);
        $requestId = (string) Str::uuid();
        $cashAccounts = $cashSale ? app(CashBankQuery::class)->activeAccounts() : collect();
        $products = $cashSale ? Product::query()->where('is_active', true)->where('track_stock', false)
            ->orderBy('code')->get(['id', 'code', 'name']) : collect();

        return view('super.customer-invoices.create', compact('customers', 'shipments', 'requestId', 'cashSale', 'cashAccounts', 'products'));
    }

    public function store(Request $request, IssueCustomerInvoiceAction $issue): RedirectResponse
    {
        $invoice = $issue($this->validateInvoice($request, false), $request->user()->id);

        return to_route('super.customer-invoices.show', $invoice);
    }

    public function storeCash(Request $request, RecordCashSaleAction $record): RedirectResponse
    {
        $invoice = $record($this->validateInvoice($request, true), $request->user()->id);

        return to_route('super.customer-invoices.show', $invoice)->with('receipt_saved', __('ui.cash_sale.saved'));
    }

    private function validateInvoice(Request $request, bool $cashSale): array
    {
        $rules = [
            'request_id' => ['required', 'uuid'],
            'customer_id' => ['required', 'integer', 'min:1'],
            'goods_sent_note_id' => ['nullable', 'integer', 'min:1'],
            'invoice_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'exchange_rate' => ['nullable', 'numeric', 'decimal:0,6', 'min:0.000001', 'max:100000000'],
            'lines' => [Rule::excludeIf($request->filled('goods_sent_note_id')), 'required', 'array', 'list', 'min:1', 'max:50'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'lines.*.unit_price' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:100000000'],
        ];
        $rules += $cashSale ? [
            'cash_bank_account_id' => ['required', 'integer', 'min:1'],
            'payment_reference' => ['nullable', 'string', 'max:150'],
            'lines.*.product_id' => ['required', 'integer', 'min:1'],
        ] : [
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:invoice_date'],
            'lines.*.description' => ['required', 'string', 'max:255'],
        ];

        return $request->validate($rules);
    }

    public function shipmentLines(Request $request, int $shipment, CustomerInvoiceShipmentQuery $query, ExchangeRateService $rates): JsonResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'integer', 'min:1'],
            'invoice_date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $preview = $query->lines($shipment, (int) $data['customer_id']);
        $rate = $preview['currency'] !== 'IDR' && isset($data['invoice_date'])
            ? $rates->effective($preview['currency'], $data['invoice_date'])
            : null;

        return response()->json($preview + [
            'suggested_rate' => $rate?->rate,
            'rate_date' => $rate?->effective_date->toDateString(),
        ]);
    }

    public function show(Request $request, int $invoice, CompanyContext $company, ReceiveCustomerInvoicePaymentAction $payments, CustomerAdvanceService $advances): View
    {
        $invoice = CustomerInvoice::query()->where('company_id', $company->id())
            ->with(['customer', 'shipment', 'journal', 'lines.product', 'lines.shipmentItem.productionOrder', 'lines.shipmentItem.product', 'receipts' => fn ($query) => $query
                ->with('account:id,code,name')->orderByDesc('payment_date')->orderByDesc('id'),
                'advanceAllocations.advance'])->findOrFail($invoice);
        $paid = round($invoice->receipts->sum('amount'), 2);
        $applied = round($invoice->advanceAllocations->sum('amount'), 2);
        $outstanding = round($invoice->total - $paid - $applied, 2);
        $accounts = $outstanding > 0 && $request->user()->can('customer-invoice.receive')
            ? $payments->accounts()->orderBy('code')->get(['id', 'code', 'name'])
            : collect();
        $requestId = (string) Str::uuid();
        $availableAdvances = $outstanding > 0 && $request->user()->can('customer-advance.allocate')
            ? $advances->advances()->where('customer_id', $invoice->customer_id)->withSum('allocations as applied', 'amount')
                ->orderBy('received_date')->orderBy('id')->get()->filter(fn ($advance) => $advance->amount > ($advance->applied ?? 0))
            : collect();

        return view('super.customer-invoices.show', compact('invoice', 'paid', 'applied', 'outstanding', 'accounts', 'requestId', 'availableAdvances'));
    }

    public function receive(Request $request, int $invoice, ReceiveCustomerInvoicePaymentAction $payments): RedirectResponse
    {
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'cash_bank_account_id' => ['required', 'integer', 'min:1'],
            'payment_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:50000000000000'],
            'reference_number' => ['nullable', 'string', 'max:150'],
        ]);

        $payments($invoice, $data, $request->user()->id);

        return to_route('super.customer-invoices.show', $invoice)->with('receipt_saved', __('ui.customer_invoice.payment_saved'));
    }

    public function pdf(int $invoice, CompanyContext $company, CompanyPdfBrandingService $branding): Response
    {
        $invoice = CustomerInvoice::query()->where('company_id', $company->id())
            ->with(['customer', 'shipment', 'lines.product', 'lines.shipmentItem.productionOrder', 'lines.shipmentItem.product'])->findOrFail($invoice);
        $filename = (Str::slug($invoice->number) ?: 'invoice-' . $invoice->id) . '.pdf';

        return app(PrintableDocumentPdf::class)->loadView('super.customer-invoices.pdf', [...$branding->data(), 'invoice' => $invoice])
            ->setPaper('a4')
            ->stream($filename);
    }
}
