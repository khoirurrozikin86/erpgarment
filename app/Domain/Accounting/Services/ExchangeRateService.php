<?php

namespace App\Domain\Accounting\Services;

use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Companies\Services\CompanyContext;
use App\Models\Company;
use App\Models\ExchangeRate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ExchangeRateService
{
    public function __construct(private CompanyContext $company, private AuditLogService $audit) {}

    public function rates(): Builder
    {
        return ExchangeRate::query()->where('company_id', $this->company->id());
    }

    public function effective(string $currency, string $date): ?ExchangeRate
    {
        return $this->rates()->where('currency', $currency)->where('effective_date', '<=', $date)
            ->orderByDesc('effective_date')->first();
    }

    public function save(array $data, int $userId): void
    {
        DB::transaction(function () use ($data, $userId) {
            $companyId = $this->company->id();
            Company::query()->lockForUpdate()->findOrFail($companyId);

            $identity = ['company_id' => $companyId, 'currency' => $data['currency'], 'effective_date' => $data['effective_date']];
            $rate = ExchangeRate::query()->firstOrNew($identity);
            $old = $rate->exists ? $rate->toArray() : null;
            $rate->fill(['rate' => $data['rate'], 'reference' => $data['reference'] ?? null]);

            if ($rate->exists && !$rate->isDirty()) {
                return;
            }

            $rate->updated_by = $userId;
            $rate->save();
            $this->audit->log($old ? 'UPDATE' : 'CREATE', 'EXCHANGE_RATE',
                __('ui.exchange_rates.audit_description', ['currency' => $rate->currency, 'date' => $rate->effective_date->toDateString()]),
                $rate, oldValues: $old, newValues: $rate->toArray(), userId: $userId);
        });
    }
}
