<?php

namespace App\Domain\Accounting\Services;

use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Companies\Services\CompanyContext;
use App\Models\ChartOfAccount;
use App\Models\FixedAsset;
use App\Models\FixedAssetDepreciation;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FixedAssetService
{
    private const ACCOUNTS = [
        'asset_account_id' => ['asset', 'debit'],
        'expense_account_id' => ['expense', 'debit'],
        'accumulated_account_id' => ['asset', 'credit'],
    ];

    public function __construct(
        private CompanyContext $company,
        private AccountingPeriodLock $periods,
        private JournalEntryService $journals,
        private AuditLogService $audit,
    ) {}

    public function assets(): Builder
    {
        return FixedAsset::query()->where('company_id', $this->company->id());
    }

    public function accountOptions(): array
    {
        $options = [];
        foreach (self::ACCOUNTS as $field => [$type, $balance]) {
            $options[$field] = $this->accountQuery($type, $balance)->orderBy('code')->get(['id', 'code', 'name']);
        }

        return $options;
    }

    public function register(array $data, int $userId): FixedAsset
    {
        return DB::transaction(function () use ($data, $userId) {
            $this->periods->lockCompany();
            if ($this->assets()->where('code', $data['code'])->exists()) {
                $this->fail('code', 'duplicate_code');
            }
            foreach (self::ACCOUNTS as $field => [$type, $balance]) {
                if (!$this->accountQuery($type, $balance)->whereKey($data[$field])->exists()) {
                    $this->fail($field, 'invalid_account');
                }
            }

            $asset = FixedAsset::create($data + ['company_id' => $this->company->id(), 'created_by' => $userId]);
            $this->audit->log('CREATE', 'FIXED_ASSET', $asset->code, $asset, newValues: $asset->toArray(), userId: $userId);

            return $asset;
        });
    }

    public function post(int $id, string $period, int $userId): void
    {
        DB::transaction(function () use ($id, $period, $userId) {
            $this->periods->lockCompany();
            $asset = $this->assets()->lockForUpdate()->findOrFail($id);
            $existing = $asset->depreciations();
            if ((clone $existing)->where('period_month', $period)->exists()) {
                return;
            }

            $index = $existing->count() + 1;
            $base = BigDecimal::of($asset->cost)->minus($asset->residual_value);
            if ($index > $asset->useful_life_months || $base->isZero()) {
                $this->fail('period', 'completed');
            }
            $next = $asset->depreciation_start->copy()->addMonthsNoOverflow($index - 1);
            if ($period !== $next->toDateString()) {
                $this->fail('period', 'invalid_period');
            }
            $date = Carbon::parse($period)->endOfMonth()->toDateString();
            if ($date > today()->toDateString()) {
                $this->fail('period', 'period_open');
            }
            $this->periods->ensureOpen($date);

            $cumulative = $base->multipliedBy($index)->dividedBy($asset->useful_life_months, 2, RoundingMode::HalfUp);
            $alreadyPosted = BigDecimal::of($existing->sum('amount'))->toScale(2, RoundingMode::HalfUp);
            $amount = $cumulative->minus($alreadyPosted);
            $journal = null;
            if (!$amount->isZero()) {
                $journal = $this->journals->create([
                    'journal_date' => $date,
                    'reference_number' => $asset->code,
                    'description' => __('ui.fixed_assets.journal_description', ['code' => $asset->code, 'period' => $next->format('Y-m')]),
                    'lines' => [
                        ['chart_of_account_id' => $asset->expense_account_id, 'debit' => (string) $amount, 'credit' => 0],
                        ['chart_of_account_id' => $asset->accumulated_account_id, 'debit' => 0, 'credit' => (string) $amount],
                    ],
                ], $userId);
            }

            $depreciation = $asset->depreciations()->create([
                'period_month' => $period, 'amount' => (string) $amount,
                'journal_entry_id' => $journal?->id, 'created_by' => $userId,
            ]);
            if ($journal) {
                $journal->update(['source_type' => FixedAssetDepreciation::class, 'source_id' => $depreciation->id, 'source_action' => 'depreciate']);
                $this->journals->post($journal, $userId);
            }
            $this->audit->log('DEPRECIATE', 'FIXED_ASSET', $asset->code, $depreciation, newValues: $depreciation->toArray(), userId: $userId);
        });
    }

    private function accountQuery(string $type, string $balance): Builder
    {
        return ChartOfAccount::query()->where('company_id', $this->company->id())->where('is_active', true)
            ->where('is_group', false)->where('account_type', $type)->where('normal_balance', $balance);
    }

    private function fail(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => __('ui.fixed_assets.'.$key)]);
    }
}
