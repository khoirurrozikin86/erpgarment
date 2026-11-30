<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashBankTransaction extends Model
{
    protected $fillable = ['company_id', 'cash_bank_account_id', 'counter_chart_account_id', 'supplier_payment_id', 'customer_invoice_receipt_id', 'opening_document_payment_id', 'customer_advance_id', 'supplier_advance_id', 'transaction_date', 'direction', 'amount', 'description', 'reference_number', 'created_by', 'request_id'];

    protected function casts(): array
    {
        return ['transaction_date' => 'date', 'amount' => 'decimal:2'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(CashBankAccount::class, 'cash_bank_account_id');
    }
    public function counterAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'counter_chart_account_id');
    }
    public function supplierPayment(): BelongsTo
    {
        return $this->belongsTo(SupplierPayment::class);
    }
    public function customerInvoiceReceipt(): BelongsTo
    {
        return $this->belongsTo(CustomerInvoiceReceipt::class);
    }
    public function openingDocumentPayment(): BelongsTo
    {
        return $this->belongsTo(OpeningDocumentPayment::class);
    }
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
