<?php

namespace App\Domain\Accounting\Services;

use App\Domain\Accounting\Actions\PostOpeningBalanceAction;
use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Companies\Services\CompanyContext;
use App\Models\CashBankAccount;
use App\Models\CashBankTransaction;
use App\Models\OpeningDocument;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OpeningDocumentService
{
    public function __construct(
        private CompanyContext $company,
        private PostOpeningBalanceAction $opening,
        private AccountingPeriodLock $periods,
        private AutomaticJournalService $journals,
        private AuditLogService $audit,
    ) {}

    public function documents(): Builder
    {
        return OpeningDocument::query()->whereHas('journalLine.journalEntry', fn (Builder $query) => $query
            ->where('company_id', $this->company->id()));
    }

    public function record(array $data, int $userId): OpeningDocument
    {
        return DB::transaction(function () use ($data, $userId) {
            $this->periods->lockCompany();
            $journal = $this->opening->existing();
            $receivable = $data['kind'] === 'receivable';
            $code = $receivable ? '1130' : '2110';
            $line = $journal?->lines()->whereHas('account', fn (Builder $query) => $query->where('code', $code))->first();
            if (!$line) {
                $this->fail('kind', 'missing_control');
            }
            if ($data['invoice_date'] > $journal->journal_date->toDateString()) {
                $this->fail('invoice_date', 'invoice_after_opening');
            }

            $documents = OpeningDocument::query()->where('journal_entry_line_id', $line->id);
            $partyColumn = $receivable ? 'customer_id' : 'supplier_id';
            if ((clone $documents)->where($partyColumn, $data['party_id'])->where('number', $data['number'])->exists()) {
                $this->fail('number', 'duplicate_number');
            }

            $capacity = BigDecimal::of($receivable ? $line->debit : $line->credit)->minus($this->money($documents->sum('amount')));
            if (BigDecimal::of($data['amount'])->isGreaterThan($capacity)) {
                $this->fail('amount', 'exceeds_control');
            }

            $document = OpeningDocument::create([
                'journal_entry_line_id' => $line->id,
                $partyColumn => $data['party_id'],
                'number' => $data['number'],
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'],
                'amount' => $data['amount'],
                'created_by' => $userId,
            ]);
            $this->audit->log(action: 'CREATE', module: 'OPENING_DOCUMENT', description: $document->number, model: $document, newValues: $document->toArray(), userId: $userId);

            return $document;
        });
    }

    public function pay(int $id, array $data, int $userId): void
    {
        DB::transaction(function () use ($id, $data, $userId) {
            $this->periods->ensureOpen($data['payment_date']);
            $document = $this->documents()->lockForUpdate()->with(['journalLine.journalEntry'])->findOrFail($id);
            if ($document->payments()->where('request_id', $data['request_id'])->exists()) {
                return;
            }
            if ($data['payment_date'] <= $document->journalLine->journalEntry->journal_date->toDateString()) {
                $this->fail('payment_date', 'payment_before_start');
            }

            $remaining = BigDecimal::of($document->amount)->minus($this->money($document->payments()->sum('amount')));
            if (BigDecimal::of($data['amount'])->isGreaterThan($remaining)) {
                $this->fail('amount', 'exceeds_document');
            }

            $account = CashBankAccount::query()->where('company_id', $this->company->id())
                ->where('is_active', true)->lockForUpdate()->find($data['cash_bank_account_id']);
            if (!$account || !$account->chart_of_account_id || $account->chart_of_account_id === $document->journalLine->chart_of_account_id) {
                $this->fail('cash_bank_account_id', 'invalid_cash_account');
            }

            $payment = $document->payments()->create($data + ['created_by' => $userId]);
            $transaction = CashBankTransaction::create([
                'company_id' => $this->company->id(),
                'cash_bank_account_id' => $account->id,
                'counter_chart_account_id' => $document->journalLine->chart_of_account_id,
                'opening_document_payment_id' => $payment->id,
                'transaction_date' => $payment->payment_date,
                'direction' => $document->customer_id ? 'in' : 'out',
                'amount' => $payment->amount,
                'description' => __('ui.opening_documents.payment_description', ['number' => $document->number]),
                'reference_number' => $payment->reference_number,
                'created_by' => $userId,
            ]);
            $journal = $this->journals->recordManualCashBankTransaction($transaction, $userId);
            $this->audit->log(action: 'PAY', module: 'OPENING_DOCUMENT', description: $transaction->description, model: $payment, newValues: $payment->toArray() + ['journal_entry_id' => $journal->id], userId: $userId);
        });
    }

    private function money(mixed $value): BigDecimal
    {
        return BigDecimal::of($value)->toScale(2, RoundingMode::HalfUp);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => __('ui.opening_documents.' . $message)]);
    }
}
