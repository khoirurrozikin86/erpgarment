<?php

namespace App\Domain\Accounting\Actions;

use App\Domain\Accounting\Queries\CustomerInvoiceShipmentQuery;
use App\Domain\Accounting\Services\AccountingPeriodLock;
use App\Domain\Accounting\Services\JournalEntryService;
use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Companies\Services\CompanyContext;
use App\Domain\Settings\Services\DocumentNumberService;
use App\Models\ChartOfAccount;
use App\Models\Customer;
use App\Models\CustomerInvoice;
use App\Models\DocumentNumbering;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IssueCustomerInvoiceAction
{
    public function __construct(
        private CompanyContext $company,
        private AccountingPeriodLock $periods,
        private JournalEntryService $journals,
        private DocumentNumberService $numbers,
        private AuditLogService $audit,
        private CustomerInvoiceShipmentQuery $shipments,
    ) {}

    public function __invoke(array $data, int $userId): CustomerInvoice
    {
        return DB::transaction(function () use ($data, $userId) {
            $this->periods->lockCompany();
            $companyId = $this->company->id();
            $existing = CustomerInvoice::query()->where('company_id', $companyId)->where('request_id', $data['request_id'])->first();
            if ($existing) {
                return $existing;
            }

            $this->periods->ensureOpen($data['invoice_date']);
            if (!Customer::query()->where('is_active', true)->whereKey($data['customer_id'])->exists()) {
                throw ValidationException::withMessages(['customer_id' => __('ui.customer_invoice.invalid_customer')]);
            }

            $shipmentId = $data['goods_sent_note_id'] ?? null;
            $shipment = $shipmentId
                ? $this->shipments->lines((int) $shipmentId, (int) $data['customer_id'], lock: true)
                : null;
            $sourceLines = $shipment['lines'] ?? $data['lines'];
            $currency = $shipment['currency'] ?? 'IDR';
            $exchangeRate = $currency === 'IDR' ? null : ($data['exchange_rate'] ?? null);
            if ($currency !== 'IDR' && $exchangeRate === null) {
                throw ValidationException::withMessages(['exchange_rate' => __('ui.customer_invoice.exchange_rate_required')]);
            }

            $accounts = ChartOfAccount::query()->where('company_id', $companyId)
                ->where('is_active', true)->where('is_group', false)->whereIn('code', ['1130', '4100'])->get()->keyBy('code');
            if ($accounts->get('1130')?->account_type !== 'asset' || $accounts->get('4100')?->account_type !== 'revenue') {
                throw ValidationException::withMessages(['invoice' => __('ui.customer_invoice.missing_accounts')]);
            }

            $lines = [];
            $total = BigDecimal::zero();
            foreach ($sourceLines as $line) {
                $unitPrice = BigDecimal::of($line['unit_price'])->multipliedBy($exchangeRate ?? 1)->toScale(4, RoundingMode::HalfUp);
                if ($unitPrice->isGreaterThan('99999999999999.9999')) {
                    throw ValidationException::withMessages(['invoice' => __('ui.customer_invoice.invalid_total')]);
                }
                $lineTotal = $unitPrice->multipliedBy($line['quantity'])->toScale(2, RoundingMode::HalfUp);
                $total = $total->plus($lineTotal);
                $lines[] = [
                    'description' => $line['description'],
                    'quantity' => $line['quantity'],
                    'unit_price' => (string) $unitPrice,
                    'source_unit_price' => $exchangeRate !== null ? $line['unit_price'] : null,
                    'goods_sent_note_item_id' => $shipmentId ? $line['goods_sent_note_item_id'] : null,
                    'total' => (string) $lineTotal,
                ];
            }

            if ($total->isLessThan('0.01') || $total->isGreaterThan('50000000000000')) {
                throw ValidationException::withMessages(['invoice' => __('ui.customer_invoice.invalid_total')]);
            }

            DocumentNumbering::firstOrCreate(
                ['company_id' => $companyId, 'document_type' => 'customer_invoice'],
                ['prefix' => 'INV', 'format' => '{PREFIX}/{YYYY}/{NUMBER}', 'next_number' => 1, 'number_length' => 5, 'reset_period' => 'yearly', 'is_active' => true],
            );

            $number = $this->numbers->generate('customer_invoice');
            $total = (string) $total;
            $journal = $this->journals->create([
                'journal_date' => $data['invoice_date'],
                'reference_number' => $number,
                'description' => __('ui.customer_invoice.journal_description', ['number' => $number]),
                'lines' => [
                    ['chart_of_account_id' => $accounts['1130']->id, 'debit' => $total, 'credit' => 0],
                    ['chart_of_account_id' => $accounts['4100']->id, 'debit' => 0, 'credit' => $total],
                ],
            ], $userId);

            $invoice = CustomerInvoice::create([
                'company_id' => $companyId,
                'customer_id' => $data['customer_id'],
                'goods_sent_note_id' => $shipmentId,
                'journal_entry_id' => $journal->id,
                'created_by' => $userId,
                'request_id' => $data['request_id'],
                'number' => $number,
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'],
                'total' => $total,
                'source_currency' => $exchangeRate !== null ? $currency : null,
                'exchange_rate' => $exchangeRate,
            ]);
            $invoice->lines()->createMany($lines);

            $journal->update(['source_type' => CustomerInvoice::class, 'source_id' => $invoice->id, 'source_action' => 'issue']);
            $this->journals->post($journal, $userId);
            $this->audit->log(action: 'ISSUE', module: 'CUSTOMER_INVOICE', description: $journal->description, model: $invoice, newValues: $invoice->load('lines')->toArray(), userId: $userId);

            return $invoice;
        });
    }
}
