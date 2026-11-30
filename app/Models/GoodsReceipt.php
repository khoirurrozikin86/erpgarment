<?php

namespace App\Models;

use App\Domain\Companies\Services\CompanyContext;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GoodsReceipt extends Model
{
    protected $fillable = ['number', 'company_id', 'purchase_order_id', 'supplier_id', 'received_by', 'received_at', 'invoice_number', 'invoice_date', 'currency', 'customs_document_code', 'customs_document_number', 'customs_document_date', 'notes', 'status', 'approved_by', 'approved_at', 'payable_chart_of_account_id'];

    protected function casts(): array
    {
        return ['received_at' => 'datetime', 'invoice_date' => 'date', 'customs_document_date' => 'date', 'approved_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('generalOrderCompany', function (Builder $query) {
            $company = app(CompanyContext::class);
            if ($company->has()) {
                $query->where(fn (Builder $scope) => $scope->whereHas('purchaseOrder')
                    ->orWhere(fn (Builder $direct) => $direct->whereNull('goods_receipts.purchase_order_id')
                        ->where('goods_receipts.company_id', $company->id())));
            }
        });
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }

    public function scopeWithPostedReceiptJournalFor(Builder $query, int $companyId): Builder
    {
        $entries = JournalEntry::query()->where('company_id', $companyId)
            ->where('status', 'posted')->where('source_action', 'original')->select('source_id');
        $itemEntries = (clone $entries)->where('source_type', GoodsReceiptItem::class);
        $movementEntries = (clone $entries)->where('source_type', StockMovement::class);
        $stockItems = StockMovement::query()->where('movement_type', 'purchase_receipt')
            ->whereIn('id', $movementEntries)->select('goods_receipt_item_id');

        return $query->whereHas('items', fn (Builder $items) => $items
            ->where(fn (Builder $sources) => $sources->whereIn('id', $itemEntries)->orWhereIn('id', $stockItems)));
    }

    public function incomingTaxInvoices(): HasMany
    {
        return $this->hasMany(IncomingTaxInvoice::class);
    }

    public function purchaseReturns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class);
    }

    public function supplierPayments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function supplierAdvanceAllocations(): HasMany
    {
        return $this->hasMany(SupplierAdvanceAllocation::class);
    }

    public function remainingPayable(int $companyId): BigDecimal
    {
        $total = BigDecimal::of($this->items()->sum('line_total'))
            ->minus($this->purchaseReturns()->sum('total_amount'))
            ->minus($this->supplierPayments()->where('company_id', $companyId)->sum('amount'))
            ->minus($this->supplierAdvanceAllocations()->whereHas('advance', fn ($advance) => $advance
                ->where('company_id', $companyId))->sum('amount'));

        return $total->toScale(2, RoundingMode::HalfUp);
    }

}
