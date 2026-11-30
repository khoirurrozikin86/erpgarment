<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierAdvanceAllocation extends Model
{
    protected $fillable = ['supplier_advance_id', 'goods_receipt_id', 'journal_entry_id', 'request_id', 'allocated_date', 'amount'];

    protected function casts(): array
    {
        return ['allocated_date' => 'date', 'amount' => 'decimal:2'];
    }

    public function advance(): BelongsTo { return $this->belongsTo(SupplierAdvance::class, 'supplier_advance_id'); }
    public function receipt(): BelongsTo { return $this->belongsTo(GoodsReceipt::class, 'goods_receipt_id'); }
}
