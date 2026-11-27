<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Actions\IssueCustomerInvoiceAction;
use App\Domain\Accounting\Actions\ReceiveCustomerInvoicePaymentAction;
use App\Domain\Accounting\Queries\CustomerInvoiceShipmentQuery;
use App\Domain\Companies\Services\CompanyContext;
use App\Domain\Companies\Services\CompanyPdfBrandingService;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceReceipt;
use App\Models\GoodsSentNote;
use Barryvdh\DomPDF\Facade\Pdf;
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
        $filters = $request->validate([
            'as_of' => ['nullable', 'date_format:Y-m-d'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
        ]);
        $asOf = $filters['as_of'] ?? today()->toDateString();
        $customerId = $filters['customer_id'] ?? null;
        $customers = Customer::query()->orderBy('name')->get(['id', 'code', 'name']);
        $query = CustomerInvoice::query()
            ->where('company_id', $company->id())
            ->where('invoice_date', '<=', $asOf)
            ->when($customerId, fn ($query) => $query->where('customer_id', $customerId));

        $paid = CustomerInvoiceReceipt::query()->whereIn('customer_invoice_id', (clone $query)->select('id'))
            ->where('payment_date', '<=', $asOf)->sum('amount');
        $balance = round((clone $query)->sum('total') - $paid, 2);
        $invoices = $query->with('customer:id,code,name')
            ->withSum(['receipts as paid' => fn ($receipts) => $receipts->where('payment_date', '<=', $asOf)], 'amount')
            ->orderBy('due_date')->orderBy('id')->paginate(25)->withQueryString();

        return view('super.customer-invoices.index', compact('asOf', 'customerId', 'customers', 'balance', 'invoices'));
    }

    public function create(CompanyContext $company): View
    {
        $customers = Customer::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
        $shipments = GoodsSentNote::query()->where('company_id', $company->id())->whereNotNull('approved_at')
            ->whereHas('items', fn ($query) => $query->whereNotNull('customer_id'))
            ->with('items:id,goods_sent_note_id,customer_id')
            ->orderByDesc('sent_date')->orderByDesc('id')->get(['id', 'number', 'sent_date']);
        $requestId = (string) Str::uuid();

        return view('super.customer-invoices.create', compact('customers', 'shipments', 'requestId'));
    }

    public function store(Request $request, IssueCustomerInvoiceAction $issue): RedirectResponse
    {
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'customer_id' => ['required', 'integer', 'min:1'],
            'goods_sent_note_id' => ['nullable', 'integer', 'min:1'],
            'invoice_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:invoice_date'],
            'exchange_rate' => ['nullable', 'numeric', 'decimal:0,6', 'min:0.000001', 'max:100000000'],
            'lines' => [Rule::excludeIf($request->filled('goods_sent_note_id')), 'required', 'array', 'list', 'min:1', 'max:50'],
            'lines.*.description' => ['required', 'string', 'max:255'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'lines.*.unit_price' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:100000000'],
        ]);

        $invoice = $issue($data, $request->user()->id);

        return to_route('super.customer-invoices.show', $invoice);
    }

    public function shipmentLines(Request $request, int $shipment, CustomerInvoiceShipmentQuery $query): JsonResponse
    {
        $data = $request->validate(['customer_id' => ['required', 'integer', 'min:1']]);
        return response()->json($query->lines($shipment, (int) $data['customer_id']));
    }

    public function show(Request $request, int $invoice, CompanyContext $company, ReceiveCustomerInvoicePaymentAction $payments): View
    {
        $invoice = CustomerInvoice::query()->where('company_id', $company->id())
            ->with(['customer', 'shipment', 'journal', 'lines', 'receipts' => fn ($query) => $query
                ->with('account:id,code,name')->orderByDesc('payment_date')->orderByDesc('id')])->findOrFail($invoice);
        $paid = round($invoice->receipts->sum('amount'), 2);
        $outstanding = round($invoice->total - $paid, 2);
        $accounts = $outstanding > 0 && $request->user()->can('customer-invoice.receive')
            ? $payments->accounts()->orderBy('code')->get(['id', 'code', 'name'])
            : collect();
        $requestId = (string) Str::uuid();

        return view('super.customer-invoices.show', compact('invoice', 'paid', 'outstanding', 'accounts', 'requestId'));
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
            ->with(['customer', 'shipment', 'lines'])->findOrFail($invoice);
        $filename = (Str::slug($invoice->number) ?: 'invoice-' . $invoice->id) . '.pdf';

        return Pdf::loadView('super.customer-invoices.pdf', [...$branding->data(), 'invoice' => $invoice])
            ->setPaper('a4')
            ->stream($filename);
    }
}
