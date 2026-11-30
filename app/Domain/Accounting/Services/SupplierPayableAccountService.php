<?php

namespace App\Domain\Accounting\Services;

use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Companies\Services\CompanyContext;
use App\Models\ChartOfAccount;
use App\Models\Company;
use App\Models\GoodsReceipt;
use App\Models\SupplierPayableAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierPayableAccountService
{
    public function __construct(private CompanyContext $company, private AuditLogService $audit) {}

    public function mappings(): Builder
    {
        return SupplierPayableAccount::query()->where('company_id', $this->company->id());
    }

    public function eligibleAccounts(): Builder
    {
        return ChartOfAccount::query()->where('company_id', $this->company->id())
            ->where('account_type', 'liability')->where('normal_balance', 'credit')
            ->where('is_active', true)->where('is_group', false);
    }

    public function resolve(?int $supplierId): ChartOfAccount
    {
        $mapping = $this->mappings()->where('supplier_id', $supplierId)->first();
        $accounts = $this->eligibleAccounts();
        $account = $mapping ? $accounts->find($mapping->chart_of_account_id) : $accounts->where('code', '2130')->first();

        if (!$account) {
            throw ValidationException::withMessages([
                'accounting' => __('ui.supplier_payable_account.'.($mapping ? 'invalid_configured' : 'missing_default')),
            ]);
        }

        return $account;
    }

    public function forReceipt(?GoodsReceipt $receipt): ChartOfAccount
    {
        $accounts = $this->eligibleAccounts();
        $account = $receipt?->payable_chart_of_account_id
            ? $accounts->find($receipt->payable_chart_of_account_id)
            : $accounts->where('code', '2130')->first();

        if (!$account) {
            throw ValidationException::withMessages(['accounting' => __('ui.supplier_payable_account.invalid_receipt_account')]);
        }

        return $account;
    }

    public function forNewReceipt(GoodsReceipt $receipt): ChartOfAccount
    {
        Company::query()->lockForUpdate()->findOrFail($this->company->id());
        $receipt = GoodsReceipt::query()->lockForUpdate()->findOrFail($receipt->id);
        if ($receipt->payable_chart_of_account_id) {
            return $this->forReceipt($receipt);
        }

        $account = $this->resolve($receipt->supplier_id);
        $receipt->update(['payable_chart_of_account_id' => $account->id]);

        return $account;
    }

    public function save(int $supplierId, ?int $accountId, int $userId): void
    {
        DB::transaction(function () use ($supplierId, $accountId, $userId) {
            $companyId = $this->company->id();
            Company::query()->lockForUpdate()->findOrFail($companyId);
            $mapping = $this->mappings()->where('supplier_id', $supplierId)->first();
            $old = $mapping?->toArray();

            if ($accountId === null) {
                if ($mapping) {
                    $this->audit->log('DELETE', 'SUPPLIER_PAYABLE_ACCOUNT', __('ui.supplier_payable_account.use_default'),
                        $mapping, oldValues: $old, userId: $userId);
                    $mapping->delete();
                }

                return;
            }

            if (!$this->eligibleAccounts()->whereKey($accountId)->exists()) {
                throw ValidationException::withMessages(['chart_of_account_id' => __('ui.supplier_payable_account.invalid_selection')]);
            }

            $mapping ??= new SupplierPayableAccount(['company_id' => $companyId, 'supplier_id' => $supplierId]);
            $mapping->chart_of_account_id = $accountId;
            if ($mapping->exists && !$mapping->isDirty('chart_of_account_id')) {
                return;
            }

            $mapping->updated_by = $userId;
            $mapping->save();
            $this->audit->log($old ? 'UPDATE' : 'CREATE', 'SUPPLIER_PAYABLE_ACCOUNT', __('ui.supplier_payable_account.title'),
                $mapping, oldValues: $old, newValues: $mapping->toArray(), userId: $userId);
        });
    }
}
