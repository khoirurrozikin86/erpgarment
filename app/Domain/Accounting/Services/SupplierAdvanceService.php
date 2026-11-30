<?php

namespace App\Domain\Accounting\Services;

use App\Domain\Accounting\Actions\ReceiveCustomerInvoicePaymentAction;
use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Companies\Services\CompanyContext;
use App\Models\CashBankTransaction;
use App\Models\ChartOfAccount;
use App\Models\GoodsReceipt;
use App\Models\Supplier;
use App\Models\SupplierAdvance;
use App\Models\SupplierAdvanceAllocation;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierAdvanceService
{
    public function __construct(
        private CompanyContext $company,
        private AccountingPeriodLock $periods,
        private ReceiveCustomerInvoicePaymentAction $cashAccounts,
        private AutomaticJournalService $automatic,
        private JournalEntryService $journals,
        private AuditLogService $audit,
        private SupplierPayableAccountService $payables,
    ) {}

    public function advances(): Builder
    {
        return SupplierAdvance::query()->where('company_id', $this->company->id());
    }

    public function payableReceipts(): Builder
    {
        return GoodsReceipt::query()->where('status', 'approved')->where('currency', 'IDR')
            ->withPostedReceiptJournalFor($this->company->id());
    }

    public function pay(array $data, int $userId): void
    {
        DB::transaction(function () use ($data, $userId) {
            $this->periods->lockCompany();
            if ($this->advances()->where('request_id', $data['request_id'])->exists()) {
                return;
            }

            $this->periods->ensureOpen($data['paid_date']);
            $account = $this->cashAccounts->accounts()->lockForUpdate()->find($data['cash_bank_account_id']);
            if (!$account) {
                $this->fail('cash_bank_account_id', 'invalid_cash');
            }
            if (!Supplier::query()->where('is_active', true)->whereKey($data['supplier_id'])->exists()) {
                $this->fail('supplier_id', 'invalid_supplier');
            }

            $prepayment = $this->account('1150', 'asset');
            if ($prepayment->id === $account->chart_of_account_id) {
                $this->fail('cash_bank_account_id', 'invalid_cash');
            }
            $advance = $this->advances()->create([
                'company_id' => $this->company->id(),
                'supplier_id' => $data['supplier_id'],
                'chart_of_account_id' => $prepayment->id,
                'created_by' => $userId,
                'request_id' => $data['request_id'],
                'paid_date' => $data['paid_date'],
                'amount' => $data['amount'],
                'reference_number' => $data['reference_number'] ?? null,
            ]);
            $transaction = CashBankTransaction::create([
                'company_id' => $this->company->id(),
                'cash_bank_account_id' => $account->id,
                'counter_chart_account_id' => $prepayment->id,
                'supplier_advance_id' => $advance->id,
                'transaction_date' => $advance->paid_date,
                'direction' => 'out',
                'amount' => $advance->amount,
                'reference_number' => $advance->reference_number,
                'description' => __('ui.supplier_advance.cash_description', ['id' => $advance->id]),
                'created_by' => $userId,
            ]);
            $journal = $this->automatic->recordManualCashBankTransaction($transaction, $userId);
            $this->audit->log('PAY', 'SUPPLIER_ADVANCE', $transaction->description, $advance,
                newValues: $advance->toArray() + ['journal_entry_id' => $journal->id], userId: $userId);
        });
    }

    public function allocate(int $advanceId, array $data, int $userId): void
    {
        DB::transaction(function () use ($advanceId, $data, $userId) {
            $this->periods->lockCompany();
            $advance = $this->advances()->lockForUpdate()->findOrFail($advanceId);
            $receipt = $this->payableReceipts()->where('supplier_id', $advance->supplier_id)
                ->lockForUpdate()->find($data['goods_receipt_id']);
            if (!$receipt) {
                $this->fail('goods_receipt_id', 'invalid_receipt');
            }
            if ($receipt->supplierAdvanceAllocations()->where('request_id', $data['request_id'])->exists()) {
                return;
            }

            $date = $data['allocated_date'];
            $this->periods->ensureOpen($date);
            if ($date < $receipt->received_at->toDateString() || $date < $advance->paid_date->toDateString()) {
                $this->fail('allocated_date', 'invalid_date');
            }
            if ($advance->opening_journal_line_id && $date === $advance->paid_date->toDateString()) {
                throw ValidationException::withMessages(['allocated_date' => __('ui.opening_documents.payment_before_start')]);
            }

            $amount = BigDecimal::of($data['amount']);
            $used = BigDecimal::of($advance->allocations()->sum('amount'))->toScale(2, RoundingMode::HalfUp);
            if ($amount->isGreaterThan(BigDecimal::of($advance->amount)->minus($used))
                || $amount->isGreaterThan($receipt->remainingPayable($this->company->id()))) {
                $this->fail('amount', 'exceeds_balance');
            }

            $payable = $this->payables->forReceipt($receipt);
            $journal = $this->journals->create([
                'journal_date' => $date,
                'reference_number' => $receipt->number,
                'description' => __('ui.supplier_advance.allocate_description', ['number' => $receipt->number]),
                'lines' => [
                    ['chart_of_account_id' => $payable->id, 'debit' => (string) $amount, 'credit' => 0],
                    ['chart_of_account_id' => $advance->chart_of_account_id, 'debit' => 0, 'credit' => (string) $amount],
                ],
            ], $userId);
            $allocation = $advance->allocations()->create([
                'goods_receipt_id' => $receipt->id,
                'journal_entry_id' => $journal->id,
                'request_id' => $data['request_id'],
                'allocated_date' => $date,
                'amount' => (string) $amount,
            ]);
            $journal->update(['source_type' => SupplierAdvanceAllocation::class, 'source_id' => $allocation->id, 'source_action' => 'apply']);
            $this->journals->post($journal, $userId);
            $this->audit->log('ALLOCATE', 'SUPPLIER_ADVANCE', $journal->description, $allocation,
                newValues: $allocation->toArray(), userId: $userId);
        });
    }

    private function account(string $code, string $type): ChartOfAccount
    {
        $account = ChartOfAccount::query()->where('company_id', $this->company->id())->where('code', $code)
            ->where('account_type', $type)->where('is_active', true)->where('is_group', false)->first();
        if (!$account) {
            throw ValidationException::withMessages(['accounting' => __('ui.supplier_advance.missing_account', ['code' => $code])]);
        }

        return $account;
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => __('ui.supplier_advance.'.$message)]);
    }
}
