<?php

namespace App\Domain\Accounting\Services;

use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Companies\Services\CompanyContext;
use App\Models\Company;
use App\Models\TaxRate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class TaxRateService
{
    public function __construct(private CompanyContext $company, private AuditLogService $audit) {}

    public function rates(): Builder
    {
        return TaxRate::query()->where('company_id', $this->company->id());
    }

    public function save(array $data, int $userId): void
    {
        DB::transaction(function () use ($data, $userId) {
            $companyId = $this->company->id();
            Company::query()->lockForUpdate()->findOrFail($companyId);

            $identity = ['company_id' => $companyId, 'code' => $data['code'], 'effective_date' => $data['effective_date']];
            $rate = TaxRate::query()->firstOrNew($identity);
            $old = $rate->exists ? $rate->toArray() : null;
            $rate->fill(['name' => $data['name'], 'percentage' => $data['percentage'], 'reference' => $data['reference'] ?? null]);

            if ($rate->exists && !$rate->isDirty()) {
                return;
            }

            $rate->updated_by = $userId;
            $rate->save();
            $this->audit->log($old ? 'UPDATE' : 'CREATE', 'TAX_RATE',
                __('ui.tax_rates.audit_description', ['code' => $rate->code, 'date' => $rate->effective_date->toDateString()]),
                $rate, oldValues: $old, newValues: $rate->toArray(), userId: $userId);
        });
    }
}
