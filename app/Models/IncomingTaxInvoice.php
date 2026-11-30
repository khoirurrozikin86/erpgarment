<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncomingTaxInvoice extends Model
{
    protected $fillable = ['company_id', 'goods_receipt_id', 'supplier_id', 'created_by', 'number', 'tax_date', 'tax_base', 'tax_amount'];

    protected function casts(): array
    {
        return ['tax_date' => 'date', 'tax_base' => 'decimal:2', 'tax_amount' => 'decimal:2'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class, 'goods_receipt_id');
    }
}
