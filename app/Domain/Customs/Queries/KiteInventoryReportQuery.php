<?php

namespace App\Domain\Customs\Queries;

use App\Domain\Inventory\Queries\FinishedGoodsMutationReportQuery;
use App\Domain\Inventory\Queries\MaterialMutationReportQuery;
use App\Models\CustomsDocumentItem;
use App\Models\GoodsReceiptItem;
use App\Models\MaterialIssueItem;
use App\Models\Product;
use App\Models\ProductionOrderStageEntry;
use App\Models\ScrapIssueDocument;
use App\Models\ScrapReceiptDocument;
use App\Models\SubcontractMaterialIssueItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

class KiteInventoryReportQuery
{
    public const REPORTS = [
        'pemasukan-bahan-baku',
        'pemakaian-bahan-baku',
        'wip-subkontrak',
        'pemasukan-hasil-produksi',
        'pengeluaran-hasil-produksi',
        'mutasi-bahan-baku',
        'mutasi-hasil-produksi',
        'waste-scrap',
    ];

    public static function headers(string $report): array
    {
        $variants = ['parent_code', 'sku_code', 'color', 'size', 'category'];
        $item = ['code', ...$variants, 'name', 'unit'];
        $mutation = ['no', ...$item, 'opening', 'incoming', 'outgoing', 'closing', 'warehouse'];
        return match ($report) {
            'pemasukan-bahan-baku' => ['no', 'recorded', 'type',
                'customs' => ['number', 'date', 'hs', 'serial'],
                'receipt' => ['number', 'date'], 'raw_code', ...$variants, 'name', 'unit',
                'qty', 'currency', 'goods_value', 'warehouse', 'subcontractor', 'origin'],
            'pemakaian-bahan-baku' => ['no', 'issue' => ['number', 'date'], ...$item,
                'qty' => ['used', 'subcontracted'], 'subcontractor'],
            'wip-subkontrak' => ['no', 'goods_issue' => ['number', 'date'], ...$item,
                'subcontracted', 'subcontractor'],
            'pemasukan-hasil-produksi' => ['no', 'document' => ['number', 'date'], ...$item,
                'qty' => ['internal', 'external'], 'warehouse'],
            'pengeluaran-hasil-produksi' => ['no', 'peb' => ['number', 'date'],
                'goods_issue' => ['number', 'date'], 'buyer', 'destination',
                ...$item, 'qty', 'currency', 'goods_value'],
            'mutasi-bahan-baku', 'mutasi-hasil-produksi' => $mutation,
            'waste-scrap' => ['no', 'bc24' => ['number', 'date'], ...$item, 'qty', 'value',
                'scrap_source', 'scrap_document', 'scrap_date'],
        };
    }

    public static function numericColumns(string $report): array
    {
        $columns = [];
        foreach (self::headers($report) as $label) {
            array_push($columns, ...(array) $label);
        }

        return array_keys(array_intersect($columns, [
            'qty', 'value', 'goods_value', 'used', 'subcontracted', 'internal', 'external',
            'opening', 'incoming', 'outgoing', 'closing',
        ]));
    }

    public function rows(string $report, int $companyId, array $filters): LazyCollection
    {
        $from = $filters['from_date'];
        $until = CarbonImmutable::parse($filters['to_date'])->addDay()->toDateString();

        $rows = match ($report) {
            'pemasukan-bahan-baku' => $this->rawMaterialReceipts($companyId, $from, $until),
            'pemakaian-bahan-baku' => $this->materialUsage($companyId, $from, $until),
            'wip-subkontrak' => $this->subcontractLines($companyId, $from, $until, 'wip')
                ->orderBy('reference_date')->orderBy('line_id')->lazy(500)->map(fn ($line) => [
                    $line->reference_number, $line->reference_date, $line->code, $line->name,
                    $line->unit, $line->external_quantity, $line->receiver,
                    'product_id' => $line->product_id,
                ]),
            'pemasukan-hasil-produksi' => $this->productionReceipts($companyId, $from, $until),
            'pengeluaran-hasil-produksi' => $this->customs($companyId, $from, $until, ['BC 3.0'], 'finished')
                ->lazy(500)->map(fn (CustomsDocumentItem $item) => [
                    $item->document->document_number, $item->document->document_date?->toDateString(),
                    $item->shipment_number, $item->shipment_date?->toDateString(), $item->document->customer?->name,
                    $item->document->customer?->country, $item->item_code,
                    $item->item_name, $item->unit, $item->quantity, $item->document->currency, $item->total_price,
                    'product_id' => $item->product_id,
                    'trace' => ['product' => $item->product_id],
                ]),
            'mutasi-bahan-baku' => $this->mutation(app(MaterialMutationReportQuery::class), $filters),
            'mutasi-hasil-produksi' => $this->mutation(app(FinishedGoodsMutationReportQuery::class), $filters),
            'waste-scrap' => $this->scrapRows($companyId, $from, $until),
        };

        $variantOffset = array_search('parent_code', Arr::flatten(self::headers($report), 1), true) - 1;

        return $rows->chunk(500)->flatMap(function (LazyCollection $chunk) use ($report, $variantOffset) {
            $products = Product::query()->with(['parentProduct:id,code', 'category:id,name'])
                ->whereKey($chunk->pluck('product_id')->unique()->values()->all())
                ->get(['id', 'parent_product_id', 'category_id', 'code', 'color', 'size'])->keyBy('id');
            $receipts = $report === 'pemasukan-bahan-baku'
                ? GoodsReceiptItem::with('purchaseOrderItem.purchaseRequestItem.materialRequestItem')
                    ->whereKey($chunk->pluck('trace.receipt_item')->filter()->unique()->values()->all())->get()->keyBy('id')
                : collect();
            $issues = $report === 'pemakaian-bahan-baku'
                ? MaterialIssueItem::with(['rawMaterialOrderItem.sourceMaterial', 'requestItem'])
                    ->whereKey($chunk->pluck('issue_item_id')->filter()->unique()->values()->all())->get()->keyBy('id')
                : collect();

            return $chunk->values()->map(function (array $row) use ($products, $receipts, $issues, $variantOffset) {
                $product = $products->get($row['product_id']);
                $receipt = $receipts->get($row['trace']['receipt_item'] ?? null);
                $receipt?->setRelation('product', $product);
                $issue = $issues->get($row['issue_item_id'] ?? null);
                $sourceCode = $row[$variantOffset - 1];
                $variants = [
                    $product?->parentProduct?->code ?? $product?->code ?? $sourceCode,
                    $product?->code ?? $sourceCode,
                    $receipt?->received_color ?? $issue?->issued_color ?? $row['order_color'] ?? $product?->color,
                    $receipt?->received_size ?? $issue?->issued_size ?? $row['order_size'] ?? $product?->size,
                    $product?->category?->name,
                ];

                unset($row['product_id'], $row['issue_item_id'], $row['order_color'], $row['order_size']);

                return [...array_slice($row, 0, $variantOffset), ...$variants, ...array_slice($row, $variantOffset)];
            });
        });
    }

    private function scrapRows(int $companyId, string $from, string $until): LazyCollection
    {
        $customs = $this->customs($companyId, $from, $until, ['BC 2.4'], 'waste')
            ->lazy(500)->map(fn (CustomsDocumentItem $item) => [
                $item->document->document_number, $item->document->document_date?->toDateString(),
                $item->item_code, $item->item_name, $item->unit, $item->quantity, $item->total_price,
                'BC 2.4', null, null, 'product_id' => $item->product_id,
            ]);
        $receipts = ScrapReceiptDocument::query()->with('scrapProduct.unit')->where('company_id', $companyId)
            ->where('receipt_date', '>=', $from)->where('receipt_date', '<', $until)
            ->orderBy('receipt_date')->orderBy('id')->lazy(500);
        $issues = ScrapIssueDocument::query()->with('scrapProduct.unit')->where('company_id', $companyId)
            ->where('issue_date', '>=', $from)->where('issue_date', '<', $until)
            ->orderBy('issue_date')->orderBy('id')->lazy(500);

        return $customs->concat($receipts->concat($issues)->map(function (ScrapReceiptDocument|ScrapIssueDocument $document) {
            $isReceipt = $document instanceof ScrapReceiptDocument;
            $date = $isReceipt ? $document->receipt_date : $document->issue_date;
            $product = $document->scrapProduct;

            return [
                $document->bc24_number, $document->bc24_date, $product?->code, $product?->name, $product?->unit?->symbol ?: $product?->unit?->name,
                $document->quantity, $document->bc24_value, __($isReceipt ? 'kite_reports.scrap_receipt' : 'kite_reports.scrap_issue'),
                $document->number, $date?->toDateString(), 'product_id' => $document->scrap_product_id,
            ];
        }));
    }

    private function rawMaterialReceipts(int $companyId, string $from, string $until): LazyCollection
    {
        $types = ['BC 2.0', 'BC 2.3', 'BC 2.4', 'BC 2.5', 'BC 2.6.2', 'BC 2.7', 'BC 2.8', 'BC 4.0'];
        $customs = $this->customs($companyId, $from, $until, $types, 'raw')
            ->withoutEagerLoads()->reorder()
            ->whereNotNull('customs_document_items.receipt_number')
            ->whereNull('customs_document_items.shipment_number')
            ->join('customs_documents as docs', 'docs.id', '=', 'customs_document_items.document_id')
            ->leftJoin('subcontractors as receiver', 'receiver.id', '=', 'docs.subcontractor_id')
            ->selectRaw('customs_document_items.id AS line_id, 0 AS source_type, DATE(docs.created_at) AS recorded_date,
                docs.document_type, docs.document_number, docs.document_date, hs_code,
                receipt_number, receipt_date, item_code, item_name, unit, quantity,
                docs.currency, total_price, receiver.name AS receiver, country_code, customs_document_items.product_id')
            ->addSelect(['trace_receipt_item_id' => GoodsReceiptItem::query()->select('id')
                ->whereColumn('goods_receipt_items.id', 'customs_document_items.goods_receipt_item_id')
                ->whereColumn('goods_receipt_items.product_id', 'customs_document_items.product_id')
                ->whereHas('goodsReceipt', fn (Builder $receipt) => $receipt->where('status', 'approved'))]);

        $receipts = GoodsReceiptItem::query()
            ->join('goods_receipts as receipts', 'receipts.id', '=', 'goods_receipt_items.goods_receipt_id')
            ->join('products as p', 'p.id', '=', 'goods_receipt_items.product_id')
            ->leftJoin('units as u', 'u.id', '=', 'p.unit_id')
            ->whereHas('goodsReceipt', fn (Builder $receipt) => $receipt->where('status', 'approved')
                ->where(fn (Builder $codes) => $codes->whereIn('customs_document_code', $types)
                    ->orWhereNull('customs_document_code')->orWhere('customs_document_code', ''))
                ->where(fn (Builder $dates) => $dates
                    ->where(fn (Builder $customsDate) => $customsDate->where('customs_document_date', '>=', $from)
                        ->where('customs_document_date', '<', $until))
                    ->orWhere(fn (Builder $receiptDate) => $receiptDate->whereNull('customs_document_date')
                        ->where('received_at', '>=', $from)->where('received_at', '<', $until))))
            ->whereHas('product', fn (Builder $product) => $this->productKind($product, 'raw'))
            ->whereNotExists(CustomsDocumentItem::query()
                ->whereColumn('customs_document_items.goods_receipt_item_id', 'goods_receipt_items.id')
                ->whereNotNull('customs_document_items.receipt_number')
                ->whereNull('customs_document_items.shipment_number')
                ->whereHas('document', fn (Builder $doc) => $doc->where('company_id', $companyId)->whereIn('document_type', $types))
                ->selectRaw('1')->toBase())
            ->selectRaw("goods_receipt_items.id AS line_id, 1 AS source_type, DATE(receipts.created_at) AS recorded_date,
                receipts.customs_document_code AS document_type, receipts.customs_document_number AS document_number,
                receipts.customs_document_date AS document_date, NULL AS hs_code,
                receipts.number AS receipt_number, DATE(receipts.received_at) AS receipt_date,
                p.code AS item_code, p.name AS item_name, COALESCE(NULLIF(u.symbol, ''), u.name) AS unit,
                goods_receipt_items.quantity, receipts.currency, goods_receipt_items.line_total AS total_price,
                NULL AS receiver, NULL AS country_code, goods_receipt_items.product_id,
                goods_receipt_items.id AS trace_receipt_item_id");

        return DB::query()->fromSub($customs->toBase()->unionAll($receipts->toBase()), 'lines')
            ->orderByRaw('COALESCE(document_date, receipt_date)')->orderBy('source_type')->orderBy('line_id')->lazy(500)->map(fn ($line) => [
                $line->recorded_date, $line->document_type, $line->document_number, $line->document_date, $line->hs_code, null,
                $line->receipt_number, $line->receipt_date, $line->item_code, $line->item_name, $line->unit, $line->quantity,
                $line->currency, $line->total_price, null, $line->receiver, $line->country_code,
                'product_id' => $line->product_id,
                'trace' => ['product' => $line->product_id, 'receipt_item' => $line->trace_receipt_item_id],
            ]);
    }

    private function customs(int $companyId, string $from, string $until, array $types, string $kind): Builder
    {
        return CustomsDocumentItem::query()
            ->with(['document.customer', 'document.subcontractor'])
            ->whereHas('document', fn (Builder $doc) => $doc->where('company_id', $companyId)
                ->whereIn('document_type', $types)->where('document_date', '>=', $from)->where('document_date', '<', $until))
            ->whereHas('product', fn (Builder $product) => $this->productKind($product, $kind))
            ->orderBy('document_id')->orderBy('id');
    }

    private function mutation(MaterialMutationReportQuery $query, array $filters): LazyCollection
    {
        return $query->builder($filters)->without('stockMovements')->lazy(500)->map(function (Product $product) {
            $opening = (float) $product->opening_balance;
            $incoming = (float) $product->quantity_in;
            $outgoing = abs((float) $product->quantity_out);

            return [$product->code, $product->name, $product->unit?->symbol ?: $product->unit?->name,
                $opening, $incoming, $outgoing, round($opening + $incoming - $outgoing, 4), null,
                'product_id' => $product->id];
        });
    }

    private function materialUsage(int $companyId, string $from, string $until): LazyCollection
    {
        $internal = MaterialIssueItem::query()->join('material_issue_documents as docs', 'docs.id', '=', 'material_issue_items.material_issue_document_id')
            ->join('products as p', 'p.id', '=', 'material_issue_items.product_id')->leftJoin('units as u', 'u.id', '=', 'p.unit_id')
            ->whereHas('document', fn (Builder $doc) => $doc->where('company_id', $companyId)
                ->where('issue_date', '>=', $from)->where('issue_date', '<', $until))
            ->selectRaw("material_issue_items.id AS line_id, 0 AS source_type, docs.number AS reference_number,
                docs.issue_date AS reference_date, p.code, p.name, COALESCE(NULLIF(u.symbol, ''), u.name) AS unit,
                NULL AS external_quantity, NULL AS receiver, p.id AS product_id, NULL AS order_color, NULL AS order_size,
                material_issue_items.quantity AS internal_quantity");

        $subcontract = $this->subcontractLines($companyId, $from, $until, 'raw')->selectRaw('NULL AS internal_quantity');

        return DB::query()->fromSub($internal->toBase()->unionAll($subcontract->toBase()), 'lines')
            ->orderBy('reference_date')->orderBy('source_type')->orderBy('line_id')->lazy(500)->map(fn ($line) => [
                $line->reference_number, $line->reference_date, $line->code, $line->name, $line->unit,
                $line->internal_quantity, $line->external_quantity, $line->receiver,
                'product_id' => $line->product_id,
                'issue_item_id' => (int) $line->source_type === 0 ? $line->line_id : null,
            ]);
    }

    private function subcontractLines(int $companyId, string $from, string $until, string $kind): Builder
    {
        $items = SubcontractMaterialIssueItem::query()
            ->join('subcontract_material_issue_documents as docs', 'docs.id', '=', 'subcontract_material_issue_items.document_id')
            ->join('products as p', 'p.id', '=', 'subcontract_material_issue_items.product_id')
            ->leftJoin('units as u', 'u.id', '=', 'p.unit_id')
            ->leftJoin('subcontractors as receiver', 'receiver.id', '=', 'docs.subcontractor_id')
            ->whereHas('document', fn (Builder $doc) => $doc->where('company_id', $companyId)
                ->where('status', 'confirmed')->where('issue_kind', $kind)
                ->where('issue_date', '>=', $from)->where('issue_date', '<', $until))
            ->selectRaw("subcontract_material_issue_items.id AS line_id, 1 AS source_type, docs.number AS reference_number,
                docs.issue_date AS reference_date, p.code, p.name, COALESCE(NULLIF(u.symbol, ''), u.name) AS unit,
                subcontract_material_issue_items.quantity AS external_quantity, receiver.name AS receiver,
                p.id AS product_id, NULL AS order_color, NULL AS order_size");

        if ($kind === 'receipt') {
            $items->whereHas('product', fn (Builder $product) => $this->productKind($product, 'finished'));
        }

        return $items;
    }

    private function productionReceipts(int $companyId, string $from, string $until): LazyCollection
    {
        $internal = ProductionOrderStageEntry::query()
            ->join('production_orders as orders', 'orders.id', '=', 'production_order_stage_entries.production_order_id')
            ->join('products as p', 'p.id', '=', 'orders.output_product_id')->leftJoin('units as u', 'u.id', '=', 'p.unit_id')
            ->whereHas('productionOrder', fn (Builder $order) => $order->where('company_id', $companyId))
            ->where('stage', 'finishing')->where('good_quantity', '>', 0)
            ->where('processed_at', '>=', $from)->where('processed_at', '<', $until)
            ->selectRaw("production_order_stage_entries.id AS line_id, 0 AS source_type, finished_goods_number AS reference_number,
                DATE(processed_at) AS reference_date, p.code, p.name, COALESCE(NULLIF(u.symbol, ''), u.name) AS unit,
                NULL AS external_quantity, NULL AS receiver, p.id AS product_id, NULLIF(orders.order_color, '') AS order_color,
                NULLIF(orders.order_size, '') AS order_size, good_quantity AS internal_quantity");

        $subcontract = $this->subcontractLines($companyId, $from, $until, 'receipt')->selectRaw('NULL AS internal_quantity');

        return DB::query()->fromSub($internal->toBase()->unionAll($subcontract->toBase()), 'lines')
            ->orderBy('reference_date')->orderBy('source_type')->orderBy('line_id')->lazy(500)->map(fn ($line) => [
                $line->reference_number, $line->reference_date, $line->code, $line->name, $line->unit,
                $line->internal_quantity, $line->external_quantity, null,
                'product_id' => $line->product_id, 'order_color' => $line->order_color, 'order_size' => $line->order_size,
            ]);
    }

    private function productKind(Builder $products, string $kind): void
    {
        $products->where(function (Builder $product) use ($kind) {
            match ($kind) {
                'raw' => $product->whereIn('garment_item_type', ['fabric', 'accessory', 'packaging'])
                    ->orWhereHas('category', fn (Builder $category) => $category->whereIn('code', ['RAW', 'FAB', 'ACC', 'PACK']))
                    ->orWhere(fn (Builder $general) => $general->where('garment_item_type', 'general')->whereHas('billOfMaterialComponents')),
                'finished' => $product->where('garment_item_type', 'finished_good')
                    ->orWhereHas('category', fn (Builder $category) => $category->where('code', 'FG')->orWhereRaw('LOWER(name) = ?', ['finished goods'])),
                'waste' => $product->whereHas('category', fn (Builder $category) => $category->where('code', 'WASTE')),
            };
        });
    }
}
