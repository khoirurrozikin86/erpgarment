<?php

namespace App\Domain\Accounting\Actions;

use App\Domain\Accounting\Services\AccountingPeriodLock;
use App\Domain\Accounting\Services\AutomaticJournalService;
use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Companies\Services\CompanyContext;
use App\Models\CashBankAccount;
use App\Models\CashBankTransaction;
use App\Models\CustomerInvoice;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReceiveCustomerInvoicePaymentAction
{
    public function __construct(
        private CompanyContext $company,
        private AccountingPeriodLock $periods,
        private AutomaticJournalService $journals,
        private AuditLogService $audit,
    ) {}

    public function accounts(): Builder
    {
        $companyId = $this->company->id();
        return CashBankAccount::query()->where('company_id', $companyId)->where('is_active', true)
            ->whereHas('chartOfAccount', fn (Builder $query) => $query->where('company_id', $companyId)
                ->where('is_active', true)->where('is_group', false)->where('account_type', 'asset'));
    }

    public function __invoke(int $invoiceId, array $data, int $userId): void
    {
        DB::transaction(function () use ($invoiceId, $data, $userId) {
            $this->periods->lockCompany();
            $companyId = $this->company->id();
            $invoice = CustomerInvoice::query()->where('company_id', $companyId)->lockForUpdate()->findOrFail($invoiceId);
            if ($invoice->receipts()->where('request_id', $data['request_id'])->exists()) {
                return;
            }

            $this->periods->ensureOpen($data['payment_date']);
            if ($data['payment_date'] < $invoice->invoice_date->toDateString()) {
                throw ValidationException::withMessages(['payment_date' => __('ui.customer_invoice.payment_before_invoice')]);
            }

            $paid = BigDecimal::of($invoice->receipts()->sum('amount'))->toScale(2, RoundingMode::HalfUp);
            $outstanding = BigDecimal::of($invoice->total)->minus($paid);
            $amount = BigDecimal::of($data['amount']);
            if ($amount->isGreaterThan($outstanding)) {
                throw ValidationException::withMessages(['amount' => __('ui.customer_invoice.payment_exceeds_balance')]);
            }

            $account = $this->accounts()->lockForUpdate()->find($data['cash_bank_account_id']);
            $receivable = $invoice->journal()->where('company_id', $companyId)->where('status', 'posted')->first()
                ?->lines()->where('debit', '>', 0)->sole()->chart_of_account_id;

            if (!$account || !$receivable || $account->chart_of_account_id === $receivable) {
                throw ValidationException::withMessages(['cash_bank_account_id' => __('ui.customer_invoice.payment_invalid_account')]);
            }

            $receipt = $invoice->receipts()->create([
                'cash_bank_account_id' => $account->id,
                'received_by' => $userId,
                'request_id' => $data['request_id'],
                'payment_date' => $data['payment_date'],
                'amount' => (string) $amount,
                'reference_number' => $data['reference_number'] ?? null,
            ]);

            $transaction = CashBankTransaction::create([
                'company_id' => $companyId,
                'cash_bank_account_id' => $account->id,
                'counter_chart_account_id' => $receivable,
                'customer_invoice_receipt_id' => $receipt->id,
                'transaction_date' => $receipt->payment_date,
                'direction' => 'in',
                'amount' => $receipt->amount,
                'description' => __('ui.customer_invoice.payment_description', ['number' => $invoice->number]),
                'reference_number' => $receipt->reference_number,
                'created_by' => $userId,
            ]);

            $journal = $this->journals->recordManualCashBankTransaction($transaction, $userId);
            $this->audit->log(action: 'RECEIVE', module: 'CUSTOMER_INVOICE',
                description: $transaction->description, model: $receipt,
                oldValues: ['outstanding' => (string) $outstanding],
                newValues: $receipt->toArray() + ['journal_entry_id' => $journal->id, 'outstanding' => (string) $outstanding->minus($amount)],
                userId: $userId);
        });
    }
}
