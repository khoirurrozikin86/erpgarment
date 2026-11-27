<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpeningDocumentPayment extends Model
{
    protected $fillable = ['cash_bank_account_id', 'created_by', 'request_id', 'payment_date', 'amount', 'reference_number'];

    protected function casts(): array
    {
        return ['payment_date' => 'date', 'amount' => 'decimal:2'];
    }

    public function account(): BelongsTo { return $this->belongsTo(CashBankAccount::class, 'cash_bank_account_id'); }
    public function document(): BelongsTo { return $this->belongsTo(OpeningDocument::class, 'opening_document_id'); }
}
