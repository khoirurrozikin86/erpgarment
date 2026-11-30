<?php

namespace App\Domain\Accounting\Services;

use App\Domain\Accounting\Actions\ReceiveCustomerInvoicePaymentAction;
use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Companies\Services\CompanyContext;
use App\Models\CashBankTransaction;
use App\Models\ChartOfAccount;
use App\Models\Customer;
use App\Models\CustomerAdvance;
use App\Models\CustomerAdvanceAllocation;
use App\Models\CustomerInvoice;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerAdvanceService
{
    public function __construct(
        private CompanyContext $company,
        private AccountingPeriodLock $periods,
        private ReceiveCustomerInvoicePaymentAction $payments,
        private AutomaticJournalService $automatic,
        private JournalEntryService $journals,
        private AuditLogService $audit,
    ) {}

    public function advances(): Builder
    {
        return CustomerAdvance::query()->where('company_id', $this->company->id());
    }

    public function receive(array $data, int $userId): void
    {
        DB::transaction(function () use ($data, $userId) {
            $this->periods->lockCompany();
            if ($this->advances()->where('request_id', $data['request_id'])->exists()) {
                return;
            }

            $this->periods->ensureOpen($data['received_date']);
            $account = $this->payments->accounts()->lockForUpdate()->find($data['cash_bank_account_id']);
            if (!$account) {
                $this->fail('cash_bank_account_id', 'invalid_cash');
            }
            if (!Customer::query()->where('is_active', true)->whereKey($data['customer_id'])->exists()) {
                $this->fail('customer_id', 'invalid_customer');
            }

            $liability = ChartOfAccount::query()->where('company_id', $this->company->id())
                ->where('code', '2140')->where('account_type', 'liability')
                ->where('is_active', true)->where('is_group', false)->first();
            if (!$liability) {
                $this->fail('accounting', 'missing_account');
            }

            $advance = CustomerAdvance::create([
                'company_id' => $this->company->id(),
                'customer_id' => $data['customer_id'],
                'chart_of_account_id' => $liability->id,
                'created_by' => $userId,
                'request_id' => $data['request_id'],
                'received_date' => $data['received_date'],
                'amount' => $data['amount'],
                'reference_number' => $data['reference_number'] ?? null,
            ]);
            $transaction = CashBankTransaction::create([
                'company_id' => $this->company->id(),
                'cash_bank_account_id' => $account->id,
                'counter_chart_account_id' => $liability->id,
                'customer_advance_id' => $advance->id,
                'transaction_date' => $advance->received_date,
                'direction' => 'in',
                'amount' => $advance->amount,
                'reference_number' => $advance->reference_number,
                'description' => __('ui.customer_advance.cash_description', ['id' => $advance->id]),
                'created_by' => $userId,
            ]);
            $journal = $this->automatic->recordManualCashBankTransaction($transaction, $userId);
            $this->audit->log('RECEIVE', 'CUSTOMER_ADVANCE', $transaction->description, $advance,
                newValues: $advance->toArray() + ['journal_entry_id' => $journal->id], userId: $userId);
        });
    }

    public function allocate(int $invoiceId, array $data, int $userId): void
    {
        DB::transaction(function () use ($invoiceId, $data, $userId) {
            $this->periods->lockCompany();
            $invoice = CustomerInvoice::query()->where('company_id', $this->company->id())->lockForUpdate()->findOrFail($invoiceId);
            if ($invoice->advanceAllocations()->where('request_id', $data['request_id'])->exists()) {
                return;
            }

            $date = $data['allocated_date'];
            $this->periods->ensureOpen($date);
            $advance = $this->advances()->where('customer_id', $invoice->customer_id)->lockForUpdate()->find($data['customer_advance_id']);
            if (!$advance) {
                $this->fail('customer_advance_id', 'invalid_advance');
            }
            if ($date < $invoice->invoice_date->toDateString() || $date < $advance->received_date->toDateString()) {
                $this->fail('allocated_date', 'invalid_date');
            }
            if ($advance->opening_journal_line_id && $date === $advance->received_date->toDateString()) {
                throw ValidationException::withMessages(['allocated_date' => __('ui.opening_documents.payment_before_start')]);
            }

            $amount = BigDecimal::of($data['amount']);
            $allocated = BigDecimal::of($advance->allocations()->sum('amount'))->toScale(2, RoundingMode::HalfUp);
            if ($amount->isGreaterThan(BigDecimal::of($advance->amount)->minus($allocated)) || $amount->isGreaterThan($invoice->remainingAmount())) {
                $this->fail('amount', 'exceeds_balance');
            }

            $receivable = $invoice->journal()->where('company_id', $this->company->id())->where('status', 'posted')->firstOrFail()
                ->lines()->where('debit', '>', 0)->sole()->chart_of_account_id;
            $journal = $this->journals->create([
                'journal_date' => $date,
                'reference_number' => $invoice->number,
                'description' => __('ui.customer_advance.allocate_description', ['number' => $invoice->number]),
                'lines' => [
                    ['chart_of_account_id' => $advance->chart_of_account_id, 'debit' => (string) $amount, 'credit' => 0],
                    ['chart_of_account_id' => $receivable, 'debit' => 0, 'credit' => (string) $amount],
                ],
            ], $userId);
            $allocation = $invoice->advanceAllocations()->create([
                'customer_advance_id' => $advance->id,
                'journal_entry_id' => $journal->id,
                'request_id' => $data['request_id'],
                'allocated_date' => $date,
                'amount' => (string) $amount,
            ]);
            $journal->update(['source_type' => CustomerAdvanceAllocation::class, 'source_id' => $allocation->id, 'source_action' => 'apply']);
            $this->journals->post($journal, $userId);
            $this->audit->log('ALLOCATE', 'CUSTOMER_ADVANCE', $journal->description, $allocation,
                newValues: $allocation->toArray(), userId: $userId);
        });
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => __('ui.customer_advance.'.$message)]);
    }
}
