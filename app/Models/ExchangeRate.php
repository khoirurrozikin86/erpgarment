<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExchangeRate extends Model
{
    protected $fillable = ['company_id', 'currency', 'effective_date', 'rate', 'reference', 'updated_by'];

    protected function casts(): array
    {
        return ['effective_date' => 'date', 'rate' => 'decimal:6'];
    }
}
