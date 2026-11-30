<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerAdvanceAllocation extends Model
{
    protected $fillable = ['customer_advance_id', 'journal_entry_id', 'request_id', 'allocated_date', 'amount'];

    protected function casts(): array
    {
        return ['allocated_date' => 'date', 'amount' => 'decimal:2'];
    }

    public function advance(): BelongsTo { return $this->belongsTo(CustomerAdvance::class, 'customer_advance_id'); }
}
