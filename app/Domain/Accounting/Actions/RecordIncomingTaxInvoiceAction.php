<?php

namespace App\Domain\Accounting\Actions;

use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Companies\Services\CompanyContext;
use App\Models\Company;
use App\Models\GoodsReceipt;
use App\Models\IncomingTaxInvoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordIncomingTaxInvoiceAction
{
    public function __construct(private CompanyContext $company, private AuditLogService $audit) {}

    public function __invoke(array $data, int $userId): void
    {
        DB::transaction(function () use ($data, $userId) {
            $companyId = $this->company->id();
            Company::query()->lockForUpdate()->findOrFail($companyId);
            $receipt = GoodsReceipt::query()->where('status', 'approved')->withPostedReceiptJournalFor($companyId)
                ->lockForUpdate()->find($data['goods_receipt_id']);
            if (!$receipt || !$receipt->supplier_id) {
                throw ValidationException::withMessages(['goods_receipt_id' => __('ui.incoming_tax_invoice.invalid_receipt')]);
            }

            $record = IncomingTaxInvoice::query()->where('company_id', $companyId)
                ->where('supplier_id', $receipt->supplier_id)->where('number', $data['number'])->first();
            if ($record) {
                $record->fill($data);
                if (!$record->isDirty()) {
                    return;
                }

                throw ValidationException::withMessages(['number' => __('ui.incoming_tax_invoice.duplicate_number')]);
            }

            $record = IncomingTaxInvoice::create($data + ['company_id' => $companyId, 'supplier_id' => $receipt->supplier_id, 'created_by' => $userId]);
            $this->audit->log('CREATE', 'INCOMING_TAX_INVOICE', $record->number, $record,
                newValues: $record->toArray(), userId: $userId);
        }, 3);
    }
}
