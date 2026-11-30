<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FixedAsset extends Model
{
    protected $fillable = [
        'company_id', 'asset_account_id', 'expense_account_id', 'accumulated_account_id', 'created_by',
        'code', 'name', 'acquired_date', 'depreciation_start', 'cost', 'residual_value', 'useful_life_months',
    ];

    protected function casts(): array
    {
        return [
            'acquired_date' => 'date', 'depreciation_start' => 'date', 'cost' => 'decimal:2',
            'residual_value' => 'decimal:2', 'useful_life_months' => 'integer',
        ];
    }

    public function assetAccount(): BelongsTo { return $this->belongsTo(ChartOfAccount::class, 'asset_account_id'); }
    public function expenseAccount(): BelongsTo { return $this->belongsTo(ChartOfAccount::class, 'expense_account_id'); }
    public function accumulatedAccount(): BelongsTo { return $this->belongsTo(ChartOfAccount::class, 'accumulated_account_id'); }
    public function depreciations(): HasMany { return $this->hasMany(FixedAssetDepreciation::class); }
}
