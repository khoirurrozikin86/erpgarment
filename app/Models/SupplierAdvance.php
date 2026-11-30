<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierAdvance extends Model
{
    protected $fillable = ['company_id', 'supplier_id', 'chart_of_account_id', 'opening_journal_line_id', 'created_by', 'request_id', 'paid_date', 'amount', 'reference_number'];

    protected function casts(): array
    {
        return ['paid_date' => 'date', 'amount' => 'decimal:2'];
    }

    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function allocations(): HasMany { return $this->hasMany(SupplierAdvanceAllocation::class); }
}
