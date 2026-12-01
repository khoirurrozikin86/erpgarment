<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Actions\RecordIncomingTaxInvoiceAction;
use App\Domain\Companies\Services\CompanyContext;
use App\Http\Controllers\Controller;
use App\Models\GoodsReceipt;
use App\Models\IncomingTaxInvoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IncomingTaxInvoiceController extends Controller
{
    public function index(Request $request, CompanyContext $company): View
    {
        $filters = $request->validate([
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from_date') ? ['after_or_equal:from_date'] : [])],
            'receipt' => ['nullable', 'integer', 'min:1'],
        ]);
        $fromDate = $filters['from_date'] ?? null;
        $toDate = $filters['to_date'] ?? null;
        if (! array_key_exists('from_date', $filters) && ! array_key_exists('to_date', $filters)) {
            $today = now();
            $toDate = $today->toDateString();
            $fromDate = $today->subMonthNoOverflow()->toDateString();
        }
        $selectedReceipt = $filters['receipt'] ?? null;
        $records = IncomingTaxInvoice::query()->where('company_id', $company->id())
            ->when($fromDate, fn ($query) => $query->where('tax_date', '>=', $fromDate))
            ->when($toDate, fn ($query) => $query->where('tax_date', '<=', $toDate))
            ->with(['receipt:id,number', 'supplier:id,name'])->orderByDesc('tax_date')->orderByDesc('id')->paginate(25)->withQueryString();
        $receipts = $request->user()->can('incoming-tax-invoice.create')
            ? GoodsReceipt::query()->where('status', 'approved')->whereNotNull('supplier_id')
                ->withPostedReceiptJournalFor($company->id())->with('supplier:id,name')
                ->orderByDesc('received_at')->orderByDesc('id')->get(['id', 'supplier_id', 'number'])
            : collect();

        return view('super.incoming-tax-invoices.index', compact('records', 'receipts', 'fromDate', 'toDate', 'selectedReceipt'));
    }

    public function store(Request $request, RecordIncomingTaxInvoiceAction $record): RedirectResponse
    {
        $data = $request->validate([
            'goods_receipt_id' => ['required', 'integer', 'min:1'],
            'number' => ['required', 'string', 'max:100'],
            'tax_date' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:today'],
            'tax_base' => ['required', 'numeric', 'decimal:0,2', 'between:0,50000000000000'],
            'tax_amount' => ['required', 'numeric', 'decimal:0,2', 'between:0,50000000000000'],
        ]);
        $record($data, $request->user()->id);

        return to_route('super.incoming-tax-invoices.index')->with('tax_invoice_saved', __('ui.incoming_tax_invoice.saved'));
    }
}
