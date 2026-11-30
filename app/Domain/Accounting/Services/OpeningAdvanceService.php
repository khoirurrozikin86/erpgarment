<?php

namespace App\Domain\Accounting\Services;

use App\Domain\Accounting\Actions\PostOpeningBalanceAction;
use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Companies\Services\CompanyContext;
use App\Models\CustomerAdvance;
use App\Models\JournalEntryLine;
use App\Models\SupplierAdvance;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OpeningAdvanceService
{
    public function __construct(
        private CompanyContext $company,
        private AccountingPeriodLock $periods,
        private PostOpeningBalanceAction $opening,
        private AuditLogService $audit,
    ) {}

    public function advances(string $kind): Builder
    {
        $model = $kind === 'sales' ? CustomerAdvance::class : SupplierAdvance::class;

        return $model::query()->where('company_id', $this->company->id());
    }

    public function openingLine(string $kind): ?JournalEntryLine
    {
        $code = $kind === 'sales' ? '2140' : '1150';

        return $this->opening->existing()?->lines()->whereHas('account', fn (Builder $query) => $query
            ->where('code', $code))->with('journalEntry')->first();
    }

    public function capacity(string $kind, JournalEntryLine $line): BigDecimal
    {
        $balance = $kind === 'sales' ? $line->credit : $line->debit;
        $recorded = $this->advances($kind)->where('opening_journal_line_id', $line->id)->sum('amount');

        return BigDecimal::of($balance)->minus(BigDecimal::of($recorded)->toScale(2, RoundingMode::HalfUp));
    }

    public function record(string $kind, array $data, int $userId): void
    {
        DB::transaction(function () use ($kind, $data, $userId) {
            $this->periods->lockCompany();
            if ($this->advances($kind)->where('request_id', $data['request_id'])->exists()) {
                return;
            }

            $line = $this->openingLine($kind);
            if (!$line) {
                throw ValidationException::withMessages(['amount' => __('ui.opening_advance.missing_control')]);
            }
            if (BigDecimal::of($data['amount'])->isGreaterThan($this->capacity($kind, $line))) {
                throw ValidationException::withMessages(['amount' => __('ui.opening_advance.exceeds_control')]);
            }

            $customer = $kind === 'sales';
            $advance = $this->advances($kind)->create([
                'company_id' => $this->company->id(),
                'opening_journal_line_id' => $line->id,
                'chart_of_account_id' => $line->chart_of_account_id,
                ($customer ? 'customer_id' : 'supplier_id') => $data['party_id'],
                ($customer ? 'received_date' : 'paid_date') => $line->journalEntry->journal_date->toDateString(),
                'request_id' => $data['request_id'],
                'created_by' => $userId,
                'amount' => $data['amount'],
                'reference_number' => $data['reference_number'] ?? null,
            ]);
            $this->audit->log('CREATE', 'OPENING_ADVANCE', __('ui.opening_advance.'.$kind), $advance,
                newValues: $advance->toArray(), userId: $userId);
        });
    }
}
