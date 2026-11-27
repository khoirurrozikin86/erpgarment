<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountingPeriodClosure extends Model
{
    public $timestamps = false;

    protected $fillable = ['company_id', 'closed_through', 'closed_by', 'closed_at', 'reopened_by', 'reopened_at'];

    protected function casts(): array
    {
        return ['closed_through' => 'date', 'closed_at' => 'datetime', 'reopened_at' => 'datetime'];
    }

    public function journals(): HasMany
    {
        return $this->hasMany(JournalEntry::class, 'source_id')->where('source_type', self::class);
    }
}
