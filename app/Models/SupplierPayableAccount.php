<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierPayableAccount extends Model
{
    protected $fillable = ['company_id', 'supplier_id', 'chart_of_account_id', 'updated_by'];

    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function account(): BelongsTo { return $this->belongsTo(ChartOfAccount::class, 'chart_of_account_id'); }
}
