<?php

namespace App\Domain\Subcontract\Services;

use App\Domain\Manufacturing\Services\ProductionStageBalance;
use App\Models\{Category, Product, ProductionOrder, SubcontractMaterialIssueDocument, SubcontractMaterialIssueItem, Unit};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubcontractProductionWip
{
    public const NEXT_STAGE = ['cutting' => 'sewing', 'sewing' => 'packing'];

    public static function openOrders(Builder $orders): Builder
    {
        $finished = DB::table('production_order_stage_entries')
            ->whereColumn('production_order_id', 'production_orders.id')
            ->where('stage', 'finishing')->whereNull('deleted_at')
            ->selectRaw('COALESCE(SUM(good_quantity), 0)');

        return $orders->whereIn('production_orders.status', ['released', 'in_progress'])
            ->where('production_orders.planned_quantity', '>', $finished);
    }

    public static function stageOutput(Builder $orders, ?string $date = null, ?string $stage = null): Builder
    {
        return $orders->whereHas('stageEntries', fn (Builder $entries) => $entries
            ->whereIn('stage', $stage === null ? array_keys(self::NEXT_STAGE) : [$stage])
            ->where('good_quantity', '>', 0)
            ->when($date, fn (Builder $query) => $query->whereDate('processed_at', '<=', $date)));
    }

    public function confirmedLines(int $companyId): Builder
    {
        return SubcontractMaterialIssueItem::query()->whereNotNull('production_order_id')
            ->whereHas('document', fn (Builder $doc) => $doc->where('company_id', $companyId)->where('status', 'confirmed'));
    }

    public function outstanding(ProductionOrder $order, string $stage, ?string $through = null): float
    {
        $lines = $this->confirmedLines($order->company_id)
            ->where('production_order_id', $order->id)->where('source_stage', $stage)
            ->when($through, fn (Builder $q) => $q->whereHas('document', fn (Builder $d) => $d->where('issue_date', '<=', $through)));

        return round((clone $lines)->whereNull('source_issue_item_id')->sum('quantity')
            - $lines->whereNotNull('source_issue_item_id')->sum('quantity'), 4);
    }

    public function outstandingByOrder(int $companyId, string $stage, ?string $through = null): Builder
    {
        return $this->confirmedLines($companyId)->where('source_stage', $stage)
            ->when($through, fn (Builder $query) => $query->whereHas('document', fn (Builder $doc) => $doc->where('issue_date', '<=', $through)))
            ->select('production_order_id')
            ->selectRaw('SUM(CASE WHEN source_issue_item_id IS NULL THEN quantity ELSE -quantity END) AS quantity')
            ->groupBy('production_order_id');
    }

    public function assertStageUnshipped(ProductionOrder $order, string $stage): void
    {
        if ($this->confirmedLines($order->company_id)->where('production_order_id', $order->id)
            ->where('source_stage', $stage)->whereNull('source_issue_item_id')->exists()) {
            throw ValidationException::withMessages(['stage' => __('subcontract_wip_flow.stage_already_sent')]);
        }
    }

    public function returnedQuantity(SubcontractMaterialIssueItem $source, int $companyId): float
    {
        return (float) $this->confirmedLines($companyId)->where('source_issue_item_id', $source->id)->sum('quantity');
    }

    public function prepareLine(array $line, SubcontractMaterialIssueDocument $document): array
    {
        if (!empty($line['source_issue_item_id'])) {
            $source = $this->source($line['source_issue_item_id'], $document);

            return [...$line, 'product_id' => $source->product_id, 'production_order_id' => $source->production_order_id,
                'source_stage' => $source->source_stage, 'style' => $source->style];
        }
        if (empty($line['production_order_id'])) {
            return $line;
        }

        $stage = $line['source_stage'] ?? '';
        if (!isset(self::NEXT_STAGE[$stage])) {
            $this->fail();
        }
        $orders = self::openOrders(ProductionOrder::where('company_id', $document->company_id));
        $order = self::stageOutput($orders, $document->issue_date->toDateString(), $stage)->find($line['production_order_id']);
        if (!$order) {
            throw ValidationException::withMessages(['items' => __('subcontract_wip_flow.no_stage_output')]);
        }
        $product = $this->productForOrder($order, $stage);

        return [...$line, 'product_id' => $product->id, 'style' => $order->model_style];
    }

    public function productCode(ProductionOrder $order, string $stage): string
    {
        $stageLabel = match ($stage) {
            'cutting' => 'CUT',
            'sewing' => 'SEW',
            default => null,
        };
        $label = implode('-', array_filter([
            'WIP', $stageLabel, mb_substr($order->model_style ?: 'MO', 0, 14),
            mb_substr($order->line_color ?? '', 0, 8), mb_substr($order->line_size ?? '', 0, 6),
        ], fn ($value) => filled($value)));
        $label = trim(preg_replace('/[^A-Z0-9-]+/', '-', strtoupper($label)), '-');

        return $label.'-'.strtoupper(substr($this->productIdentity($order, $stage), 0, 10));
    }

    private function productIdentity(ProductionOrder $order, string $stage): string
    {
        return hash('sha256', json_encode([
            $order->company_id, $order->output_product_id, $stage, $order->line_color, $order->line_size,
        ], JSON_THROW_ON_ERROR));
    }

    public function productForOrder(ProductionOrder $order, string $stage): Product
    {
        if (!$order->outputProduct) {
            $this->fail();
        }

        $code = $this->productCode($order, $stage);
        $oldLabel = $stage === 'recorded' ? $order->outputProduct->code : strtoupper($stage);
        $oldCode = mb_substr('WIP-'.$oldLabel, 0, 25).'-'.substr($this->productIdentity($order, $stage), 0, 24);
        $existing = Product::query()->where('code', $oldCode)->lockForUpdate()->first();
        if ($existing) {
            $existing->update(['code' => $code]);

            return $existing;
        }

        $shortIdentity = strtoupper(substr($this->productIdentity($order, $stage), 0, 10));
        $existing = Product::query()->where('garment_item_type', 'work_in_process')
            ->where('track_stock', false)->where('code', 'like', 'WIP-%-'.$shortIdentity)
            ->lockForUpdate()->first();
        if ($existing) {
            return $existing;
        }

        $category = Category::firstOrCreate(['code' => 'WIP'], ['name' => 'Barang Setengah Jadi', 'is_active' => true]);
        $unit = Unit::where('code', 'PCS')->firstOrFail();

        return Product::firstOrCreate(['code' => $code], [
            'name' => $order->outputProduct->name,
            'category_id' => $category->id, 'unit_id' => $unit->id, 'product_type' => 'stock',
            'garment_item_type' => 'work_in_process', 'track_stock' => false, 'is_active' => true,
            'color' => $order->line_color, 'size' => $order->line_size, 'style_code' => $order->model_style,
        ]);
    }

    public function validateIssue(SubcontractMaterialIssueDocument $document, Collection $items): void
    {
        $orders = $this->lockOrders($document, $items);
        foreach ($items->groupBy('production_order_id') as $id => $lines) {
            $order = $orders->get($id);
            if (!self::openOrders(ProductionOrder::query())->whereKey($order->id)->exists()) {
                throw ValidationException::withMessages(['items' => __('subcontract_wip_flow.mo_closed')]);
            }
            foreach ($lines->groupBy('source_stage') as $stage => $stageLines) {
                $next = self::NEXT_STAGE[$stage];
                $processed = $order->stageEntries()->where('stage', $next)->sum('input_quantity');
                $outside = $this->outstanding($order, $stage);
                $available = min(
                    app(ProductionStageBalance::class)->remaining($order, $next),
                    (float) $order->planned_quantity - $processed - $outside,
                );
                $through = $document->issue_date->toDateString();
                $entries = $order->stageEntries()->whereDate('processed_at', '<=', $through);
                $onDate = (clone $entries)->where('stage', $stage)->sum('good_quantity')
                    - (clone $entries)->where('stage', $next)->sum('input_quantity')
                    - $this->outstanding($order, $stage, $through);
                $limit = round(max(0, min($available, $onDate)), 4);
                if (round($stageLines->sum('quantity'), 4) > $limit) {
                    throw ValidationException::withMessages(['stock' => __('subcontract_wip_flow.insufficient', [
                        'mo' => $order->number,
                        'available' => \App\Support\DisplayNumber::format($limit, 4),
                    ])]);
                }
            }
        }
    }

    public function validateReceipt(SubcontractMaterialIssueDocument $document, Collection $items): void
    {
        $this->lockOrders($document, $items);
        foreach ($items->groupBy('source_issue_item_id') as $id => $lines) {
            $source = $this->source($id, $document);
            if ($document->issue_date->lt($source->document->issue_date)
                || round($lines->sum('quantity'), 4) > round($source->quantity - $this->returnedQuantity($source, $document->company_id), 4)) {
                throw ValidationException::withMessages(['items' => __('subcontract_wip_flow.excess_return')]);
            }
        }
    }

    private function source(int $id, SubcontractMaterialIssueDocument $receipt): SubcontractMaterialIssueItem
    {
        $source = $this->confirmedLines($receipt->company_id)->with('document.contract')
            ->whereHas('document', fn (Builder $doc) => $doc->where('issue_kind', 'wip')->where('subcontractor_id', $receipt->subcontractor_id))
            ->find($id);
        if (!$source || $source->document->contract?->contract_number !== $receipt->contract_number) {
            $this->fail();
        }

        return $source;
    }

    private function lockOrders(SubcontractMaterialIssueDocument $document, Collection $items): Collection
    {
        $ids = $items->pluck('production_order_id')->unique();
        $orders = ProductionOrder::where('company_id', $document->company_id)->whereKey($ids->all())
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        if ($orders->count() !== $ids->count()) {
            $this->fail();
        }

        return $orders;
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['items' => __('subcontract_wip_flow.invalid_source')]);
    }
}
