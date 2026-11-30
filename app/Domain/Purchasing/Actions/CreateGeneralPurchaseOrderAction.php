<?php

namespace App\Domain\Purchasing\Actions;

use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Companies\Services\CompanyContext;
use App\Domain\Settings\Services\DocumentNumberService;
use App\Models\Company;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateGeneralPurchaseOrderAction
{
    public function __construct(
        private CompanyContext $company,
        private DocumentNumberService $numbers,
        private AuditLogService $audit,
    ) {}

    public function __invoke(array $data, int $userId): PurchaseOrder
    {
        return DB::transaction(function () use ($data, $userId) {
            $companyId = $this->company->id();
            Company::query()->lockForUpdate()->findOrFail($companyId);
            $existing = PurchaseOrder::query()->where('company_id', $companyId)->where('request_id', $data['request_id'])->first();
            if ($existing) {
                return $existing;
            }
            if (!Supplier::query()->where('is_active', true)->whereKey($data['supplier_id'])->exists()) {
                throw ValidationException::withMessages(['supplier_id' => __('ui.general_purchase.invalid_supplier')]);
            }

            $productIds = array_column($data['items'], 'product_id');
            if (Product::query()->where('is_active', true)->whereKey($productIds)->count() !== count($productIds)) {
                throw ValidationException::withMessages(['items' => __('ui.general_purchase.invalid_items')]);
            }

            $total = BigDecimal::zero();
            $items = [];
            foreach ($data['items'] as $item) {
                $value = BigDecimal::of($item['quantity'])->multipliedBy($item['unit_price'])->toScale(2, RoundingMode::HalfUp);
                $total = $total->plus($value);
                $items[] = $item + ['line_total' => (string) $value];
            }

            if ($total->isGreaterThan('50000000000000')) {
                throw ValidationException::withMessages(['items' => __('ui.general_purchase.invalid_total')]);
            }
            $order = PurchaseOrder::create([
                'company_id' => $companyId,
                'request_id' => $data['request_id'],
                'supplier_id' => $data['supplier_id'],
                'created_by' => $userId,
                'number' => $this->numbers->generate('purchase_order'),
                'order_date' => today(),
                'expected_delivery_at' => $data['expected_delivery_at'] ?? null,
                'payment_terms' => $data['payment_terms'] ?? null,
                'notes' => $data['notes'] ?? null,
                'total_amount' => (string) $total,
                'status' => 'draft',
            ]);
            $order->items()->createMany($items);
            $this->audit->log('CREATE', 'PURCHASE_ORDER', __('ui.general_purchase.audit', ['number' => $order->number]), $order,
                newValues: $order->load('items')->toArray(), userId: $userId);

            return $order;
        });
    }
}
