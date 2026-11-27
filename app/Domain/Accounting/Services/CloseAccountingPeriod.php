<?php

namespace App\Domain\Accounting\Services;

use App\Domain\Accounting\Queries\TrialBalanceQuery;
use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Companies\Services\CompanyContext;
use App\Domain\Settings\Services\DocumentNumberService;
use App\Models\AccountingPeriodClosure;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CloseAccountingPeriod
{
    public function __construct(
        private CompanyContext $company,
        private AccountingPeriodLock $lock,
        private TrialBalanceQuery $balances,
        private DocumentNumberService $numbers,
        private AuditLogService $audit,
    ) {}

    public function close(int $year, int $userId): void
    {
        $date = sprintf('%04d-12-31', $year);

        DB::transaction(function () use ($date, $year, $userId) {
            $this->lock->ensureOpen($date);
            $latest = $this->lock->latestActive();
            if ($latest && $year !== $latest->closed_through->year + 1) {
                $this->fail('sequential');
            }

            if ($date >= today()->toDateString()) {
                $this->fail('past_year');
            }

            $companyId = $this->company->id();
            if (JournalEntry::query()->where('company_id', $companyId)->where('status', 'draft')->where('journal_date', '<=', $date)->exists()) {
                $this->fail('pending_drafts');
            }

            $report = $this->balances->report($date, $date);
            if ($report['differences']['closing'] != 0) {
                $this->fail('unbalanced');
            }

            $lines = [];
            $net = 0;
            foreach ($report['rows']->whereIn('account_type', ['revenue', 'expense']) as $row) {
                $cents = (int) round(($row->amounts['closing_credit'] - $row->amounts['closing_debit']) * 100);
                if ($cents !== 0) {
                    $lines[] = $this->line($row->id, $cents);
                    $net += $cents;
                }
            }

            if ($net !== 0) {
                $retainedEarnings = ChartOfAccount::query()->where('company_id', $companyId)
                    ->where('code', '3200')->where('account_type', 'equity')
                    ->where('is_active', true)->where('is_group', false)->first();
                if (!$retainedEarnings) {
                    $this->fail('missing_equity');
                }
                $lines[] = $this->line($retainedEarnings->id, -$net);
            }

            $closure = AccountingPeriodClosure::create([
                'company_id' => $companyId,
                'closed_through' => $date,
                'closed_by' => $userId,
                'closed_at' => now(),
            ]);

            if ($lines !== []) {
                $this->writeJournal($closure, 'closing', $lines, $userId);
            }

            $this->audit->log(action: 'CLOSE', module: 'ACCOUNTING_PERIOD', description: "Menutup periode {$date}", model: $closure, newValues: $closure->toArray(), userId: $userId);
        });
    }

    public function reopen(int $closureId, int $userId): void
    {
        DB::transaction(function () use ($closureId, $userId) {
            $this->lock->lockCompany();
            $closure = $this->lock->latestActive();
            if (!$closure || $closure->id !== $closureId) {
                $this->fail('latest_only');
            }

            $closing = $closure->journals()->where('source_action', 'closing')->with('lines')->first();
            if ($closing) {
                $lines = $closing->lines->map(fn ($line) => [
                    'chart_of_account_id' => $line->chart_of_account_id,
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                ])->all();
                $this->writeJournal($closure, 'reopening', $lines, $userId);
            }

            $oldValues = $closure->toArray();
            $closure->update(['reopened_by' => $userId, 'reopened_at' => now()]);
            $this->audit->log(action: 'REOPEN', module: 'ACCOUNTING_PERIOD', description: 'Membuka kembali periode ' . $closure->closed_through->toDateString(), model: $closure, oldValues: $oldValues, newValues: $closure->toArray(), userId: $userId);
        });
    }

    private function line(int $accountId, int $cents): array
    {
        return [
            'chart_of_account_id' => $accountId,
            'debit' => max($cents, 0) / 100,
            'credit' => max(-$cents, 0) / 100,
        ];
    }

    private function writeJournal(AccountingPeriodClosure $closure, string $action, array $lines, int $userId): void
    {
        $date = $closure->closed_through->toDateString();
        $total = round(array_sum(array_column($lines, 'debit')), 2);
        $entry = $closure->journals()->create([
            'company_id' => $closure->company_id,
            'source_type' => AccountingPeriodClosure::class,
            'source_action' => $action,
            'number' => $this->numbers->generate('journal_entry'),
            'journal_date' => $date,
            'description' => ($action === 'closing' ? 'Jurnal Penutup ' : 'Pembalik Jurnal Penutup ') . $date,
            'total_debit' => $total,
            'total_credit' => $total,
            'status' => 'posted',
            'created_by' => $userId,
            'posted_by' => $userId,
            'posted_at' => now(),
        ]);

        foreach ($lines as $index => $line) {
            $entry->lines()->create($line + ['line_number' => $index + 1]);
        }
    }

    private function fail(string $key): never
    {
        throw ValidationException::withMessages(['accounting' => __('ui.accounting_period.' . $key)]);
    }
}
