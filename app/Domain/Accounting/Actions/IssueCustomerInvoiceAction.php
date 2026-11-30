<?php

namespace App\Domain\Accounting\Actions;

use App\Domain\Accounting\Queries\CustomerInvoiceShipmentQuery;
use App\Domain\Accounting\Services\AccountingPeriodLock;
use App\Domain\Accounting\Services\CustomerReceivableAccountService;
use App\Domain\Accounting\Services\ExchangeRateService;
use App\Domain\Accounting\Services\JournalEntryService;
use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Companies\Services\CompanyContext;
use App\Domain\Settings\Services\DocumentNumberService;
use App\Models\ChartOfAccount;
use App\Models\Customer;
use App\Models\CustomerInvoice;
use App\Models\DocumentNumbering;
use App\Models\Product;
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
        private ExchangeRateService $rates,
        private CustomerReceivableAccountService $receivables,
    ) {}

    public function __invoke(array $data, int $userId, bool $cashSale = false): CustomerInvoice
    {
        return DB::transaction(function () use ($data, $userId, $cashSale) {
            $this->periods->lockCompany();
            $companyId = $this->company->id();
            $existing = CustomerInvoice::query()->where('company_id', $companyId)->where('request_id', $data['request_id'])->first();
            if ($existing) {
                if ($existing->is_cash_sale !== $cashSale) {
                    throw ValidationException::withMessages(['invoice' => __('ui.cash_sale.request_conflict')]);
                }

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
            $exchangeRate = $currency === 'IDR'
                ? null
                : ($data['exchange_rate'] ?? $this->rates->effective($currency, $data['invoice_date'])?->rate);
            if ($currency !== 'IDR' && $exchangeRate === null) {
                throw ValidationException::withMessages(['exchange_rate' => __('ui.customer_invoice.exchange_rate_required')]);
            }

            $receivable = $this->receivables->resolve((int) $data['customer_id']);
            $sales = ChartOfAccount::query()->where('company_id', $companyId)->where('code', '4100')
                ->where('account_type', 'revenue')->where('is_active', true)->where('is_group', false)->first();
            if (!$sales) {
                throw ValidationException::withMessages(['invoice' => __('ui.customer_receivable_account.missing_sales')]);
            }

            $lines = [];
            $total = BigDecimal::zero();
            $manualCashSale = $cashSale && !$shipmentId;
            $products = $manualCashSale
                ? Product::query()->where('is_active', true)->where('track_stock', false)
                    ->whereKey(array_column($sourceLines, 'product_id'))->get(['id', 'code', 'name'])->keyBy('id')
                : collect();
            foreach ($sourceLines as $index => $line) {
                $product = $manualCashSale ? $products->get($line['product_id'] ?? null) : null;
                if ($manualCashSale && !$product) {
                    throw ValidationException::withMessages(["lines.$index.product_id" => __('ui.cash_sale.invalid_product')]);
                }
                $unitPrice = BigDecimal::of($line['unit_price'])->multipliedBy($exchangeRate ?? 1)->toScale(4, RoundingMode::HalfUp);
                if ($unitPrice->isGreaterThan('99999999999999.9999')) {
                    throw ValidationException::withMessages(['invoice' => __('ui.customer_invoice.invalid_total')]);
                }
                $lineTotal = $unitPrice->multipliedBy($line['quantity'])->toScale(2, RoundingMode::HalfUp);
                $total = $total->plus($lineTotal);
                $lines[] = [
                    'description' => $product ? mb_substr($product->code.' — '.$product->name, 0, 255) : $line['description'],
                    'product_id' => $product?->id,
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
                    ['chart_of_account_id' => $receivable->id, 'debit' => $total, 'credit' => 0],
                    ['chart_of_account_id' => $sales->id, 'debit' => 0, 'credit' => $total],
                ],
            ], $userId);

            $invoice = CustomerInvoice::create([
                'company_id' => $companyId,
                'is_cash_sale' => $cashSale,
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
