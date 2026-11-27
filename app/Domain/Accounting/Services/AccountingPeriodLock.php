<?php

namespace App\Domain\Accounting\Services;

use App\Domain\Companies\Services\CompanyContext;
use App\Models\AccountingPeriodClosure;
use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class AccountingPeriodLock
{
    public function __construct(private CompanyContext $company) {}

    public function closures(): Builder
    {
        return AccountingPeriodClosure::query()->where('company_id', $this->company->id());
    }

    public function lockCompany(): void
    {
        Company::query()->lockForUpdate()->findOrFail($this->company->id());
    }

    public function latestActive(): ?AccountingPeriodClosure
    {
        return $this->closures()->whereNull('reopened_at')->orderByDesc('closed_through')->lockForUpdate()->first();
    }

    public function ensureOpen($date): void
    {
        $this->lockCompany();
        $closure = $this->latestActive();

        if ($closure && Carbon::parse($date)->toDateString() <= $closure->closed_through->toDateString()) {
            throw ValidationException::withMessages([
                'accounting' => __('ui.accounting_period.locked', ['date' => $closure->closed_through->toDateString()]),
            ]);
        }
    }
}
