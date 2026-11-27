<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerInvoice extends Model
{
    protected $fillable = [
        'company_id', 'customer_id', 'goods_sent_note_id', 'journal_entry_id',
        'created_by', 'request_id', 'number', 'invoice_date', 'due_date', 'total', 'source_currency', 'exchange_rate',
    ];

    protected function casts(): array
    {
        return ['invoice_date' => 'date', 'due_date' => 'date', 'total' => 'decimal:2', 'exchange_rate' => 'decimal:6'];
    }

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function shipment(): BelongsTo { return $this->belongsTo(GoodsSentNote::class, 'goods_sent_note_id')->withTrashed(); }
    public function journal(): BelongsTo { return $this->belongsTo(JournalEntry::class, 'journal_entry_id'); }
    public function lines(): HasMany { return $this->hasMany(CustomerInvoiceLine::class)->orderBy('id'); }
    public function receipts(): HasMany { return $this->hasMany(CustomerInvoiceReceipt::class); }
}
