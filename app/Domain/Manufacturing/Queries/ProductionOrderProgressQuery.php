<?php

namespace App\Domain\Manufacturing\Queries;

use App\Domain\Manufacturing\Services\RawMaterialOrderGroups;
use App\Models\{GoodsReceipt, MaterialIssueDocument, MaterialRequest, ProductionOrder, ProductionOrderStageEntry, PurchaseOrder, PurchaseRequest, User};
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Lang;

class ProductionOrderProgressQuery
{
    public const STAGES = ['cutting', 'sewing', 'packing', 'finishing'];

    public function __construct(private readonly RawMaterialOrderGroups $materialGroups) {}

    public function documents(ProductionOrder $order, Collection $lines, User $user): array
    {
        $requests = MaterialRequest::query()->where(function ($query) use ($order, $lines) {
            $query->whereIn('production_order_id', $lines->pluck('id'));
            if ($order->production_order_header_id) {
                $query->orWhere('production_order_header_id', $order->production_order_header_id);
            }
        });
        $purchaseRequests = PurchaseRequest::query()
            ->whereIn('material_request_id', (clone $requests)->select('id'));
        $purchaseOrders = PurchaseOrder::query()
            ->whereIn('purchase_request_id', (clone $purchaseRequests)->select('id'));
        $receipts = GoodsReceipt::query()
            ->whereIn('purchase_order_id', (clone $purchaseOrders)->select('id'));
        $issues = MaterialIssueDocument::query()->where('company_id', $order->company_id)
            ->where(function ($query) use ($order, $requests) {
                $query->whereIn('material_request_id', (clone $requests)->select('id'))
                    ->orWhereHas('rawMaterialOrder', fn ($source) => $source
                        ->where('company_id', $order->company_id)
                        ->where('production_order_number', $order->number));
            });

        $sections = [];
        foreach ([
            ['mr', $requests, 'material-requests', 'created_at', 'status'],
            ['pr', $purchaseRequests, 'purchase-requests', 'created_at', 'status'],
            ['po', $purchaseOrders, 'purchase-orders', 'order_date', 'status'],
            ['receipt', $receipts, 'goods-receipts', 'received_at', 'status'],
            ['mis', $issues, 'material-issues', 'issue_date', 'production_receipt_status'],
        ] as [$key, $query, $module, $date, $status]) {
            if (!$user->can($module.'.view')) {
                continue;
            }
            $relations = match ($key) {
                'pr' => ['items.materialRequestItem'],
                'po' => ['items.purchaseRequestItem.materialRequestItem'],
                'receipt' => ['items.purchaseOrderItem.purchaseRequestItem.materialRequestItem'],
                'mis' => ['items.requestItem', 'items.rawMaterialOrderItem.sourceMaterial'],
                default => [],
            };
            $sections[$key] = $query->with(['items.product.unit', 'items.product.parentProduct:id,code,name', 'items.product.variants:id,parent_product_id,code,variant_key', ...$relations])
                ->orderBy($date)->orderBy('id')->get()
                ->map(fn ($document) => [
                    'number' => $document->number,
                    'date' => $document->{$date}?->format('d/m/Y'),
                    'status' => $this->documentStatus($key, $document->{$status} ?? 'pending'),
                    'items' => $this->itemQuantities($document->items, $key),
                ]);
        }

        return $sections;
    }

    public function stages(Collection $lines): Collection
    {
        return ProductionOrderStageEntry::query()->whereIn('production_order_id', $lines->pluck('id'))
            ->whereIn('stage', self::STAGES)
            ->select('production_order_id', 'stage')
            ->selectRaw('SUM(good_quantity) as quantity, MIN(processed_at) as started_at')
            ->groupBy('production_order_id', 'stage')->get()
            ->groupBy('production_order_id')->map(fn (Collection $stages) => $stages->keyBy('stage'));
    }

    public function variantProgress(Collection $lines, Collection $stageTotals): Collection
    {
        return $lines->groupBy(fn ($line) => json_encode([$line->output_product_id, $line->model_style, $line->line_color, $line->line_size]))
            ->map(function (Collection $variantLines) use ($stageTotals) {
                $target = $variantLines->sum('planned_quantity');
                $quantities = collect(self::STAGES)->mapWithKeys(fn ($stage) => [
                    $stage => $variantLines->sum(fn ($line) => $stageTotals->get($line->id)?->get($stage)?->quantity ?? 0),
                ]);
                $recorded = collect(self::STAGES)->mapWithKeys(fn ($stage) => [
                    $stage => $variantLines->contains(fn ($line) => $stageTotals->get($line->id)?->has($stage) ?? false),
                ]);

                return [
                    'line' => $variantLines->first(),
                    'target' => $target,
                    'quantities' => $quantities,
                    'recorded' => $recorded,
                    'remaining' => max(0, round($target - $quantities['finishing'], 4)),
                ];
            });
    }

    private function documentStatus(string $kind, string $status): string
    {
        $translation = 'production_progress.'.($kind === 'mis' ? 'mis_statuses.' : 'statuses.').$status;

        return Lang::has($translation) ? __($translation) : $status;
    }

    private function itemQuantities(Collection $items, string $kind): Collection
    {
        return $items->map(function ($item) use ($kind) {
            $product = $item->product;
            $source = match ($kind) {
                'pr' => $item->materialRequestItem,
                'po' => $item->purchaseRequestItem?->materialRequestItem,
                'receipt' => $item->purchaseOrderItem?->purchaseRequestItem?->materialRequestItem,
                default => $item,
            };
            $color = $kind === 'mis' ? $item->issued_color : $source?->color;
            $size = $kind === 'mis' ? $item->issued_size : $source?->size;

            return [
                'parent_id' => $product?->parent_product_id ?: $item->product_id,
                ...$this->materialGroups->itemCodes($product, $color, $size),
                'unit_id' => $product?->unit_id,
                'unit' => $product?->unit?->symbol ?: $product?->unit?->name,
                'name' => $product?->parentProduct?->name ?? $product?->name ?? '—',
                'color' => trim($color ?? '') ?: ($product?->parent_product_id ? $product->color : null),
                'size' => trim($size ?? '') ?: ($product?->parent_product_id ? $product->size : null),
                'quantity' => $item->quantity,
            ];
        })->groupBy(fn (array $line) => json_encode([
            $line['parent_id'], $line['sku_code'], $line['unit_id'], mb_strtolower($line['color'] ?? ''), mb_strtolower($line['size'] ?? ''),
        ]))->map(function (Collection $lines) {
            $first = $lines->first();

            $total = round($lines->sum('quantity'), 4);

            return [
                'parent_code' => $first['parent_code'],
                'sku_code' => $first['sku_code'],
                'name' => $first['name'],
                'color' => $first['color'],
                'size' => $first['size'],
                'quantity' => $total,
                'unit' => $first['unit'],
            ];
        })->sortBy([['name', 'asc'], ['color', 'asc'], ['size', 'asc'], ['sku_code', 'asc']])->values();
    }
}
