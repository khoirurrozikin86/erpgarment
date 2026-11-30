<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashBankTransfer extends Model
{
    protected $fillable = [
        'company_id', 'from_account_id', 'to_account_id', 'journal_entry_id',
        'created_by', 'request_id', 'transfer_date', 'amount', 'reference_number', 'notes',
    ];

    protected function casts(): array
    {
        return ['transfer_date' => 'date', 'amount' => 'decimal:2'];
    }

    public function fromAccount(): BelongsTo { return $this->belongsTo(CashBankAccount::class, 'from_account_id'); }
    public function toAccount(): BelongsTo { return $this->belongsTo(CashBankAccount::class, 'to_account_id'); }
    public function journal(): BelongsTo { return $this->belongsTo(JournalEntry::class, 'journal_entry_id'); }
    public function transactions(): HasMany { return $this->hasMany(CashBankTransaction::class); }
}
