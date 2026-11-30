<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FixedAssetDepreciation extends Model
{
    protected $fillable = ['journal_entry_id', 'created_by', 'period_month', 'amount'];

    protected function casts(): array
    {
        return ['period_month' => 'date', 'amount' => 'decimal:2'];
    }

    public function journal(): BelongsTo { return $this->belongsTo(JournalEntry::class, 'journal_entry_id'); }
}
