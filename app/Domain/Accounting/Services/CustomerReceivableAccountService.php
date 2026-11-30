<?php

namespace App\Domain\Accounting\Services;

use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Companies\Services\CompanyContext;
use App\Models\ChartOfAccount;
use App\Models\Company;
use App\Models\CustomerReceivableAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerReceivableAccountService
{
    public function __construct(private CompanyContext $company, private AuditLogService $audit) {}

    public function mappings(): Builder
    {
        return CustomerReceivableAccount::query()->where('company_id', $this->company->id());
    }

    public function eligibleAccounts(): Builder
    {
        return ChartOfAccount::query()->where('company_id', $this->company->id())
            ->where('account_type', 'asset')->where('normal_balance', 'debit')
            ->where('is_active', true)->where('is_group', false);
    }

    public function resolve(int $customerId): ChartOfAccount
    {
        $mapping = $this->mappings()->where('customer_id', $customerId)->first();
        $accounts = $this->eligibleAccounts();
        $account = $mapping ? $accounts->find($mapping->chart_of_account_id) : $accounts->where('code', '1130')->first();

        if (!$account) {
            throw ValidationException::withMessages([
                'invoice' => __('ui.customer_receivable_account.'.($mapping ? 'invalid_configured' : 'missing_default')),
            ]);
        }

        return $account;
    }

    public function save(int $customerId, ?int $accountId, int $userId): void
    {
        DB::transaction(function () use ($customerId, $accountId, $userId) {
            $companyId = $this->company->id();
            Company::query()->lockForUpdate()->findOrFail($companyId);
            $mapping = $this->mappings()->where('customer_id', $customerId)->first();
            $old = $mapping?->toArray();

            if ($accountId === null) {
                if ($mapping) {
                    $this->audit->log('DELETE', 'CUSTOMER_RECEIVABLE_ACCOUNT', __('ui.customer_receivable_account.use_default'),
                        $mapping, oldValues: $old, userId: $userId);
                    $mapping->delete();
                }

                return;
            }

            if (!$this->eligibleAccounts()->whereKey($accountId)->exists()) {
                throw ValidationException::withMessages(['chart_of_account_id' => __('ui.customer_receivable_account.invalid_selection')]);
            }

            $mapping ??= new CustomerReceivableAccount(['company_id' => $companyId, 'customer_id' => $customerId]);
            $mapping->chart_of_account_id = $accountId;
            if ($mapping->exists && !$mapping->isDirty('chart_of_account_id')) {
                return;
            }

            $mapping->updated_by = $userId;
            $mapping->save();
            $this->audit->log($old ? 'UPDATE' : 'CREATE', 'CUSTOMER_RECEIVABLE_ACCOUNT', __('ui.customer_receivable_account.title'),
                $mapping, oldValues: $old, newValues: $mapping->toArray(), userId: $userId);
        });
    }
}
