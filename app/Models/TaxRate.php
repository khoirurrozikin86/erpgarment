<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaxRate extends Model
{
    protected $fillable = ['company_id', 'code', 'name', 'effective_date', 'percentage', 'reference', 'updated_by'];

    protected function casts(): array
    {
        return ['effective_date' => 'date', 'percentage' => 'decimal:4'];
    }
}
