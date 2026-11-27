<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OpeningDocument extends Model
{
    protected $fillable = ['journal_entry_line_id', 'customer_id', 'supplier_id', 'created_by', 'number', 'invoice_date', 'due_date', 'amount'];

    protected function casts(): array
    {
        return ['invoice_date' => 'date', 'due_date' => 'date', 'amount' => 'decimal:2'];
    }

    public function journalLine(): BelongsTo { return $this->belongsTo(JournalEntryLine::class, 'journal_entry_line_id'); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function payments(): HasMany { return $this->hasMany(OpeningDocumentPayment::class); }
}
