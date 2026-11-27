<?php

namespace App\Domain\Accounting\Queries;

use App\Domain\Companies\Services\CompanyContext;
use App\Models\CustomerInvoice;
use App\Models\GoodsSentNote;
use Illuminate\Validation\ValidationException;

class CustomerInvoiceShipmentQuery
{
    public function __construct(private CompanyContext $company) {}

    public function lines(int $shipmentId, int $customerId, bool $lock = false): array
    {
        $companyId = $this->company->id();
        $shipment = GoodsSentNote::query()->where('company_id', $companyId)->whereNotNull('approved_at')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->find($shipmentId);

        $items = $shipment?->items()->where('customer_id', $customerId)
            ->with(['product:id,code,name', 'productionOrder:id,company_id,currency,price_per_unit'])
            ->orderBy('id')->get();

        if (!$items || $items->isEmpty()) {
            $this->fail('invalid_shipment');
        }

        if (CustomerInvoice::query()->where('company_id', $companyId)
            ->where('customer_id', $customerId)->where('goods_sent_note_id', $shipmentId)->exists()) {
            $this->fail('shipment_invoiced');
        }

        $lines = $items->map(function ($item) use ($companyId) {
            $order = $item->productionOrder;
            if (!$order || $order->company_id !== $companyId || $order->price_per_unit <= 0 || !$item->product || $item->quantity <= 0) {
                $this->fail('shipment_missing_price');
            }
            $currency = strtoupper(trim($order->currency ?? ''));
            if (!preg_match('/^[A-Z]{3}$/D', $currency)) {
                $this->fail('shipment_invalid_currency');
            }

            return [
                'goods_sent_note_item_id' => $item->id,
                'description' => mb_substr($item->product->code . ' — ' . $item->product->name, 0, 255),
                'quantity' => $item->quantity,
                'unit_price' => $order->price_per_unit,
                'currency' => $currency,
            ];
        });

        $currencies = $lines->pluck('currency')->unique();
        if ($currencies->count() !== 1) {
            $this->fail('shipment_mixed_currencies');
        }

        return ['currency' => $currencies->first(), 'lines' => $lines->all()];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['goods_sent_note_id' => __('ui.customer_invoice.' . $message)]);
    }
}
