<?php

namespace App\Domain\Accounting\Actions;

use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Companies\Services\CompanyContext;
use App\Models\Company;
use App\Models\CustomerInvoice;
use App\Models\OutgoingTaxInvoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordOutgoingTaxInvoiceAction
{
    public function __construct(private CompanyContext $company, private AuditLogService $audit) {}

    public function __invoke(array $data, int $userId): void
    {
        DB::transaction(function () use ($data, $userId) {
            $companyId = $this->company->id();
            Company::query()->lockForUpdate()->findOrFail($companyId);
            if (!CustomerInvoice::query()->where('company_id', $companyId)->whereKey($data['customer_invoice_id'])->exists()) {
                throw ValidationException::withMessages(['customer_invoice_id' => __('ui.outgoing_tax_invoice.invalid_invoice')]);
            }

            $record = OutgoingTaxInvoice::query()->where('company_id', $companyId)->where('number', $data['number'])->first();
            if ($record) {
                $record->fill($data);
                if (!$record->isDirty()) {
                    return;
                }

                throw ValidationException::withMessages(['number' => __('ui.outgoing_tax_invoice.duplicate_number')]);
            }

            $record = OutgoingTaxInvoice::create($data + ['company_id' => $companyId, 'created_by' => $userId]);
            $this->audit->log('CREATE', 'OUTGOING_TAX_INVOICE', $record->number, $record,
                newValues: $record->toArray(), userId: $userId);
        });
    }
}
