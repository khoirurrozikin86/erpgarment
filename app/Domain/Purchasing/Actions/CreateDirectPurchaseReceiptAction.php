<?php

namespace App\Domain\Purchasing\Actions;

use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Companies\Services\CompanyContext;
use App\Domain\Settings\Services\DocumentNumberService;
use App\Models\Company;
use App\Models\GoodsReceipt;
use App\Models\Product;
use App\Models\Supplier;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateDirectPurchaseReceiptAction
{
    public function __construct(
        private CompanyContext $company,
        private DocumentNumberService $numbers,
        private AuditLogService $audit,
    ) {}

    public function __invoke(array $data, int $userId): GoodsReceipt
    {
        return DB::transaction(function () use ($data, $userId) {
            $company = $this->company->id();
            Company::query()->lockForUpdate()->findOrFail($company);
            if (GoodsReceipt::query()->where('company_id', $company)->where('supplier_id', $data['supplier_id'])
                ->where('invoice_number', $data['invoice_number'])->exists()) {
                throw ValidationException::withMessages(['invoice_number' => __('ui.direct_purchase.duplicate_invoice')]);
            }
            if (!Supplier::query()->where('is_active', true)->whereKey($data['supplier_id'])->exists()) {
                throw ValidationException::withMessages(['supplier_id' => __('ui.general_purchase.invalid_supplier')]);
            }

            $products = Product::query()->where('is_active', true)->whereKey(array_column($data['items'], 'product_id'))->get()->keyBy('id');
            $items = [];
            $total = BigDecimal::zero();
            foreach ($data['items'] as $index => $line) {
                $product = $products->get($line['product_id']);
                if (!$product) {
                    throw ValidationException::withMessages(["items.$index.product_id" => __('ui.direct_purchase.invalid_item')]);
                }
                $lot = $line['lot_number'] ?? null;
                if ($product->track_stock && blank($lot)) {
                    throw ValidationException::withMessages(["items.$index.lot_number" => __('ui.workflow.lot_number_required')]);
                }
                $value = BigDecimal::of($line['quantity'])->multipliedBy($line['unit_price'])->toScale(2, RoundingMode::HalfUp);
                $total = $total->plus($value);
                $items[] = $line + ['line_total' => (string) $value];
            }
            if ($total->isZero() || $total->isGreaterThan('50000000000000')) {
                throw ValidationException::withMessages(['items' => __('ui.direct_purchase.invalid_total')]);
            }

            $receipt = GoodsReceipt::create([
                'company_id' => $company, 'number' => $this->numbers->generate('goods_receipt'),
                'supplier_id' => $data['supplier_id'], 'received_by' => $userId, 'received_at' => $data['received_at'],
                'invoice_number' => $data['invoice_number'], 'invoice_date' => $data['invoice_date'],
                'currency' => 'IDR', 'notes' => $data['notes'] ?? null, 'status' => 'pending',
            ]);
            $receipt->items()->createMany($items);
            $this->audit->log('CREATE', 'GOODS_RECEIPT', __('ui.direct_purchase.audit', ['number' => $receipt->number]), $receipt,
                newValues: $receipt->load('items')->toArray(), userId: $userId);

            return $receipt;
        });
    }
}
