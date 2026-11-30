<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerAdvance extends Model
{
    protected $fillable = ['company_id', 'customer_id', 'chart_of_account_id', 'opening_journal_line_id', 'created_by', 'request_id', 'received_date', 'amount', 'reference_number'];

    protected function casts(): array
    {
        return ['received_date' => 'date', 'amount' => 'decimal:2'];
    }

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function allocations(): HasMany { return $this->hasMany(CustomerAdvanceAllocation::class); }
}
