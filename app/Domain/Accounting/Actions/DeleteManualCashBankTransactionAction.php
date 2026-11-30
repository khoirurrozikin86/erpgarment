<?php

namespace App\Domain\Accounting\Actions;

use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Accounting\Services\AutomaticJournalService;
use App\Domain\Companies\Services\CompanyContext;
use App\Models\CashBankTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteManualCashBankTransactionAction
{
    public function __construct(private CompanyContext $company, private AuditLogService $auditLog, private AutomaticJournalService $journals) {}

    public function __invoke(CashBankTransaction $transaction, int $userId): void
    {
        DB::transaction(function () use ($transaction, $userId) {
            $transaction = CashBankTransaction::query()->where('company_id', $this->company->id())->lockForUpdate()->findOrFail($transaction->id);
            if ($transaction->cash_bank_transfer_id) {
                throw ValidationException::withMessages(['transaction' => __('ui.cash_bank_transfer.managed')]);
            }
            if ($transaction->supplier_advance_id) {
                throw ValidationException::withMessages(['transaction' => __('ui.supplier_advance.cash_managed')]);
            }
            if ($transaction->customer_advance_id) {
                throw ValidationException::withMessages(['transaction' => __('ui.customer_advance.cash_managed')]);
            }
            if ($transaction->opening_document_payment_id) {
                throw ValidationException::withMessages(['transaction' => __('ui.opening_documents.payment_managed')]);
            }
            if ($transaction->customer_invoice_receipt_id) {
                throw ValidationException::withMessages(['transaction' => __('ui.customer_invoice.payment_managed')]);
            }
            if ($transaction->supplier_payment_id) {
                throw ValidationException::withMessages(['transaction' => 'Mutasi otomatis dari Payable tidak dapat dihapus dari halaman Cash & Bank.']);
            }

            $oldValues = $transaction->toArray();
            $this->journals->reverseManualCashBankTransaction($transaction, $userId);
            $this->auditLog->log(action: 'DELETE', module: 'CASH_BANK_TRANSACTION', description: "Menghapus mutasi kas/bank {$transaction->id}", model: $transaction, oldValues: $oldValues, newValues: null);
            $transaction->delete();
        });
    }
}
