<?php

namespace App\Domain\Accounting\Actions;

use App\Models\CustomerInvoice;
use Illuminate\Support\Facades\DB;

class RecordCashSaleAction
{
    public function __construct(
        private IssueCustomerInvoiceAction $issue,
        private ReceiveCustomerInvoicePaymentAction $receive,
    ) {}

    public function __invoke(array $data, int $userId): CustomerInvoice
    {
        return DB::transaction(function () use ($data, $userId) {
            $data['due_date'] = $data['invoice_date'];
            $invoice = ($this->issue)($data, $userId, cashSale: true);
            ($this->receive)($invoice->id, [
                'request_id' => $data['request_id'],
                'cash_bank_account_id' => $data['cash_bank_account_id'],
                'payment_date' => $data['invoice_date'],
                'amount' => $invoice->total,
                'reference_number' => $data['payment_reference'] ?? null,
            ], $userId);

            return $invoice;
        });
    }
}
