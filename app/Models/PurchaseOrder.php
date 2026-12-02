<?php

namespace App\Models;

use App\Domain\Companies\Services\CompanyContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    protected $hidden = ['approval_signature'];

    protected $fillable = [
        'number', 'purchase_request_id', 'supplier_id', 'created_by', 'order_date', 'company_id', 'request_id',
        'expected_delivery_at', 'payment_terms', 'notes', 'total_amount', 'status', 'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'expected_delivery_at' => 'date',
            'issued_at' => 'datetime',
            'approved_at' => 'datetime',
            'total_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('generalOrderCompany', function (Builder $query) {
            $company = app(CompanyContext::class);
            if ($company->has()) {
                $query->where(fn (Builder $scope) => $scope->whereNull('purchase_orders.company_id')
                    ->orWhere('purchase_orders.company_id', $company->id()));
            }
        });
    }

    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function emailLogs(): HasMany
    {
        return $this->hasMany(PurchaseOrderEmailLog::class)->latest('sent_at');
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }
}
