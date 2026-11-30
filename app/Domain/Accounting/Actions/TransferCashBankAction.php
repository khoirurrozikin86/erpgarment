<?php

namespace App\Domain\Accounting\Actions;

use App\Domain\Accounting\Queries\CashBankQuery;
use App\Domain\Accounting\Services\AccountingPeriodLock;
use App\Domain\Accounting\Services\JournalEntryService;
use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Companies\Services\CompanyContext;
use App\Models\CashBankTransfer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferCashBankAction
{
    public function __construct(
        private CompanyContext $company,
        private AccountingPeriodLock $periods,
        private CashBankQuery $accounts,
        private JournalEntryService $journals,
        private AuditLogService $audit,
    ) {}

    public function __invoke(array $data, int $userId): void
    {
        DB::transaction(function () use ($data, $userId) {
            $this->periods->lockCompany();
            $companyId = $this->company->id();
            if (CashBankTransfer::query()->where('company_id', $companyId)->where('request_id', $data['request_id'])->exists()) {
                return;
            }
            $this->periods->ensureOpen($data['transfer_date']);

            $accounts = $this->accounts->activeAccountQuery()->whereKey([$data['from_account_id'], $data['to_account_id']])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($accounts->count() !== 2) {
                throw ValidationException::withMessages(['from_account_id' => __('ui.cash_bank_transfer.invalid_accounts')]);
            }
            $from = $accounts->get($data['from_account_id']);
            $to = $accounts->get($data['to_account_id']);
            $description = __('ui.cash_bank_transfer.description', ['from' => $from->code, 'to' => $to->code]);
            $reference = $data['reference_number'] ?? null;

            $journal = $this->journals->create([
                'journal_date' => $data['transfer_date'],
                'reference_number' => $reference,
                'description' => $description,
                'lines' => [
                    ['chart_of_account_id' => $to->chart_of_account_id, 'debit' => $data['amount'], 'credit' => 0],
                    ['chart_of_account_id' => $from->chart_of_account_id, 'debit' => 0, 'credit' => $data['amount']],
                ],
            ], $userId);

            $transfer = CashBankTransfer::create([
                'company_id' => $companyId, 'journal_entry_id' => $journal->id, 'created_by' => $userId,
                'from_account_id' => $from->id, 'to_account_id' => $to->id, 'transfer_date' => $data['transfer_date'],
                'request_id' => $data['request_id'], 'amount' => $data['amount'],
                'reference_number' => $reference, 'notes' => $data['notes'] ?? null,
            ]);
            $attributes = [
                'company_id' => $companyId, 'created_by' => $userId, 'transaction_date' => $data['transfer_date'],
                'amount' => $data['amount'], 'description' => $description, 'reference_number' => $reference ?? $journal->number,
            ];
            $transfer->transactions()->createMany([
                $attributes + ['cash_bank_account_id' => $from->id, 'counter_chart_account_id' => $to->chart_of_account_id, 'direction' => 'out'],
                $attributes + ['cash_bank_account_id' => $to->id, 'counter_chart_account_id' => $from->chart_of_account_id, 'direction' => 'in'],
            ]);

            $journal->update(['source_type' => CashBankTransfer::class, 'source_id' => $transfer->id, 'source_action' => 'transfer']);
            $this->journals->post($journal, $userId);
            $this->audit->log('TRANSFER', 'CASH_BANK', $description, $transfer, newValues: $transfer->toArray(), userId: $userId);
        });
    }
}
