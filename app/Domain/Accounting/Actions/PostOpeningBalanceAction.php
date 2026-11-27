<?php

namespace App\Domain\Accounting\Actions;

use App\Domain\Accounting\Services\AccountingPeriodLock;
use App\Domain\Accounting\Services\JournalEntryService;
use App\Domain\Companies\Services\CompanyContext;
use App\Models\ChartOfAccount;
use App\Models\Company;
use App\Models\JournalEntry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PostOpeningBalanceAction
{
    private const SOURCE_ACTION = 'opening-balance';

    public function __construct(
        private CompanyContext $company,
        private AccountingPeriodLock $periods,
        private JournalEntryService $journals,
    ) {}

    public function existing(): ?JournalEntry
    {
        return JournalEntry::query()->where('company_id', $this->company->id())
            ->where('source_type', Company::class)->where('source_id', $this->company->id())
            ->where('source_action', self::SOURCE_ACTION)->first();
    }

    public function firstTransactionDate(): ?string
    {
        return JournalEntry::query()->where('company_id', $this->company->id())->where('status', 'posted')->min('journal_date');
    }

    public function accounts(): Builder
    {
        return ChartOfAccount::query()->where('company_id', $this->company->id())
            ->where('is_active', true)->where('is_group', false)->whereIn('account_type', ['asset', 'liability', 'equity']);
    }

    public function __invoke(array $data, int $userId): JournalEntry
    {
        return DB::transaction(function () use ($data, $userId) {
            $date = Carbon::parse($data['start_date'])->subDay()->toDateString();
            $this->periods->ensureOpen($date);

            if ($this->existing()) {
                throw ValidationException::withMessages(['start_date' => __('ui.opening_balance.already_posted')]);
            }
            $first = $this->firstTransactionDate();
            if ($first && $date >= $first) {
                throw ValidationException::withMessages(['start_date' => __('ui.opening_balance.before_first', ['date' => $first])]);
            }

            $ids = array_column($data['lines'], 'chart_of_account_id');
            if ($this->accounts()->whereIn('id', $ids)->count() !== count($ids)) {
                throw ValidationException::withMessages(['lines' => __('ui.opening_balance.invalid_accounts')]);
            }

            $journal = $this->journals->create([
                'journal_date' => $date,
                'reference_number' => $data['reference_number'] ?? null,
                'description' => __('ui.opening_balance.journal_description', ['date' => $data['start_date']]),
                'lines' => $data['lines'],
            ], $userId);
            $journal->update([
                'source_type' => Company::class,
                'source_id' => $this->company->id(),
                'source_action' => self::SOURCE_ACTION,
            ]);

            return $this->journals->post($journal, $userId);
        });
    }
}
