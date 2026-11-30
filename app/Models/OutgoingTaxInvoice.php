<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutgoingTaxInvoice extends Model
{
    protected $fillable = ['company_id', 'customer_invoice_id', 'created_by', 'number', 'tax_date', 'tax_base', 'tax_amount'];

    protected function casts(): array
    {
        return ['tax_date' => 'date', 'tax_base' => 'decimal:2', 'tax_amount' => 'decimal:2'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(CustomerInvoice::class, 'customer_invoice_id');
    }
}
