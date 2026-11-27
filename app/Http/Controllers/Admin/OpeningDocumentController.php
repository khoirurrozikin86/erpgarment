<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Actions\PostOpeningBalanceAction;
use App\Domain\Accounting\Queries\CashBankQuery;
use App\Domain\Accounting\Services\OpeningDocumentService;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OpeningDocumentController extends Controller
{
    public function index(string $kind, PostOpeningBalanceAction $opening, OpeningDocumentService $service): View
    {
        $receivable = $kind === 'receivable';
        $column = $receivable ? 'customer_id' : 'supplier_id';
        $journal = $opening->existing()?->load('lines.account');
        $line = $journal?->lines->first(fn ($line) => $line->account->code === ($receivable ? '1130' : '2110'));
        $control = $line ? (float) ($receivable ? $line->debit : $line->credit) : 0;
        $query = $service->documents()->whereNotNull($column);
        $unallocated = round($control - (clone $query)->sum('amount'), 2);
        $documents = $query->with(['customer', 'supplier'])->withSum('payments as paid', 'amount')
            ->orderBy('due_date')->orderBy('id')->paginate(25);
        $parties = $unallocated > 0 ? ($receivable ? Customer::query() : Supplier::query())->orderBy('name')->get(['id', 'code', 'name']) : collect();

        return view('super.opening-documents.index', compact('kind', 'control', 'unallocated', 'documents', 'parties', 'journal'));
    }

    public function store(Request $request, string $kind, OpeningDocumentService $service): RedirectResponse
    {
        $data = $request->validate([
            'party_id' => ['required', 'integer', Rule::exists($kind === 'receivable' ? 'customers' : 'suppliers', 'id')],
            'number' => ['required', 'string', 'max:100'],
            'invoice_date' => ['required', 'date_format:Y-m-d'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:invoice_date'],
            'amount' => $this->amountRules(),
        ]);
        $document = $service->record($data + ['kind' => $kind], $request->user()->id);

        return to_route('super.opening-documents.show', [$kind, $document->id])->with('opening_document_status', __('ui.opening_documents.recorded'));
    }

    public function show(string $kind, int $document, OpeningDocumentService $service, CashBankQuery $cashBank): View
    {
        $document = $service->documents()->whereNotNull($kind === 'receivable' ? 'customer_id' : 'supplier_id')
            ->with(['customer', 'supplier', 'journalLine.journalEntry', 'payments' => fn ($query) => $query
                ->with('account')->orderByDesc('payment_date')->orderByDesc('id')])->findOrFail($document);
        $outstanding = round($document->amount - $document->payments->sum('amount'), 2);
        $canPay = Gate::allows($kind === 'receivable' ? 'customer-invoice.receive' : 'account-payable.pay');
        $accounts = $outstanding > 0 && $canPay ? $cashBank->activeAccounts() : collect();
        $requestId = (string) Str::uuid();

        return view('super.opening-documents.show', compact('kind', 'document', 'outstanding', 'accounts', 'requestId', 'canPay'));
    }

    public function pay(Request $request, string $kind, int $document, OpeningDocumentService $service): RedirectResponse
    {
        Gate::authorize($kind === 'receivable' ? 'customer-invoice.receive' : 'account-payable.pay');
        $service->documents()->whereNotNull($kind === 'receivable' ? 'customer_id' : 'supplier_id')->findOrFail($document);
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'cash_bank_account_id' => ['required', 'integer', 'min:1'],
            'payment_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'amount' => $this->amountRules(),
            'reference_number' => ['nullable', 'string', 'max:150'],
        ]);
        $service->pay($document, $data, $request->user()->id);

        return to_route('super.opening-documents.show', [$kind, $document])->with('opening_document_status', __('ui.customer_invoice.payment_saved'));
    }

    private function amountRules(): array
    {
        return ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:20000000000000'];
    }
}
