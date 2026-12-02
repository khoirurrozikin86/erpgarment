<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Companies\Services\CompanyContext;
use App\Domain\Purchasing\Queries\OutgoingGoodsReportQuery;
use App\Domain\Purchasing\Queries\GoodsTraceDocuments;
use App\Domain\Purchasing\Queries\GoodsTraceItemColumns;
use App\Exports\OutgoingGoodsReportExport;
use App\Http\Controllers\Controller;
use App\Models\{GoodsReceiptItem, GoodsSentNoteItem, MaterialIssueItem, Product, ProductionOrder, ProductionOrderMaterial, ProductionOrderStageEntry};
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class OutgoingGoodsReportController extends Controller
{
    private function filters(Request $request): array
    {
        $filters = $request->validate([
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'in:10,25,50,100'],
        ]);
        $filters['from_date'] ??= now()->subMonthNoOverflow()->toDateString();
        $filters['to_date'] ??= now()->toDateString();
        if ($filters['to_date'] < $filters['from_date']) throw ValidationException::withMessages(['to_date' => __('bc_reports.the_end_date_must_be_on_or_after_the_start_date')]);
        return $filters;
    }

    public function index(Request $request, OutgoingGoodsReportQuery $query, CompanyContext $company)
    {
        $filters = $this->filters(new Request($request->except(['search'])));
        if ($request->ajax()) {
            return app(\App\Domain\Customs\Queries\BcReportDataTable::class)->response(
                $request, $filters, 'outgoing', fn (array $filters) => $query->builder($company->id(), $filters)
            );
        }
        return view('super.reports.outgoing.index', compact('filters'));
    }

    public function export(Request $request, CompanyContext $company)
    {
        return Excel::download(new OutgoingGoodsReportExport($company->id(), $this->filters($request)), 'laporan-pengeluaran-barang.xlsx');
    }

    public function trace(Request $request, Product $product, CompanyContext $company, GoodsTraceDocuments $traceDocuments)
    {
        $filters = $request->validate(['mo' => ['nullable', 'integer', 'min:1'], 'export' => ['nullable', 'boolean']]);
        abort_if($request->boolean('export') && ! $request->user()->can('inventory-report.view'), 403);
        $product->load(['unit', 'parentProduct:id,code', 'category:id,name']);
        $ordersQuery = ProductionOrder::where('company_id', $company->id())->where('output_product_id', $product->id);
        $orders = (clone $ordersQuery)->orderBy('number')->get(['id', 'number', 'planned_quantity']);
        if ($request->expectsJson()) return response()->json(['orders' => $orders]);
        $selected = !empty($filters['mo']) ? (clone $ordersQuery)->findOrFail($filters['mo']) : null;
        if (!$request->routeIs('super.reports.outgoing.trace.results', 'super.reports.kite.pengeluaran-hasil-produksi.trace.results') && !$request->boolean('export')) {
            return view('super.reports.outgoing.trace', compact('product', 'orders', 'selected'));
        }

        $ids = $selected ? collect([$selected->id]) : $orders->pluck('id');
        $numbers = $selected ? [$selected->number] : $orders->pluck('number')->all();
        $materials = ProductionOrderMaterial::with(['productionOrder', 'product.unit', 'product.parentProduct:id,code', 'product.category:id,name'])->whereIn('production_order_id', $ids)->get();
        $issues = MaterialIssueItem::with(['document.request.productionOrder', 'document.rawMaterialOrder', 'product.unit', 'product.parentProduct:id,code', 'product.category:id,name', 'requestItem:id,color,size', 'rawMaterialOrderItem.sourceMaterial:id,color,size'])
            ->whereHas('document', function ($q) use ($company, $ids, $numbers) {
                $q->where('company_id', $company->id())->where(function ($q) use ($ids, $numbers) {
                    $q->whereHas('request', fn ($q) => $q->whereIn('production_order_id', $ids))
                        ->orWhereHas('rawMaterialOrder', fn ($q) => $q->whereIn('production_order_number', $numbers));
                });
            })->get();
        $receipts = GoodsReceiptItem::with(['goodsReceipt', 'product.unit', 'product.parentProduct:id,code', 'product.category:id,name', 'purchaseOrderItem.purchaseRequestItem.materialRequestItem'])
            ->whereHas('goodsReceipt', fn ($q) => $q->where('status', 'approved'))
            ->whereHas('inventoryLot.allocations.stockMovement', fn ($q) => $q->where('movement_type', 'material_issue')->whereIn('material_issue_item_id', $issues->pluck('id')))->get();
        $finished = ProductionOrderStageEntry::with('productionOrder')->whereIn('production_order_id', $ids)->where('stage', 'finishing')->orderBy('processed_at')->get();
        $deliveries = GoodsSentNoteItem::with(['note', 'productionOrder'])->where('product_id', $product->id)->whereIn('production_order_id', $ids)
            ->whereHas('note', fn ($q) => $q->where('company_id', $company->id())->whereNotNull('approved_at'))->get();
        $unit = $product->unit?->symbol ?: $product->unit?->name;
        $incomingReferences = $traceDocuments->incoming($company->id(), $receipts);
        $outgoingReferences = $traceDocuments->outgoing($company->id(), $deliveries);
        $sections = [
            ['quantity_column' => 10, 'title' => __('bc_reports.1_production_planning_mo_and_bom'), 'headers' => [__('bc_reports.mo_no'), __('bc_reports.buyer_po'), __('bc_reports.order_date'), __('bc_reports.product_code'), ...GoodsTraceItemColumns::headings(), __('bc_reports.consumption'), __('bc_reports.unit')],
                'rows' => $materials->map(fn ($m) => [$m->productionOrder?->number, $m->productionOrder?->buyer_po_number, $m->productionOrder?->po_date?->format('d-m-Y'), $product->code, ...GoodsTraceItemColumns::values($m->product, $m->color, $m->size), $m->required_quantity, $m->product?->unit?->symbol ?: $m->product?->unit?->name]), 'note' => __('bc_reports.consumption_shows_material_requirements_stored_on_the_mo')],
            ['quantity_column' => 12, 'title' => __('bc_reports.2_raw_material_receipts'), 'headers' => [__('bc_reports.receipt_no_2'), __('bc_reports.receipt_date_2'), __('bc_reports.submission_no'), __('bc_reports.customs_document'), __('bc_reports.customs_document_no'), __('bc_reports.customs_document_date'), ...GoodsTraceItemColumns::headings(), __('bc_reports.received_quantity'), __('bc_reports.unit')],
                'rows' => $receipts->map(fn ($i) => [$i->goodsReceipt?->number, $i->goodsReceipt?->received_at?->format('d-m-Y'), ...($incomingReferences->get($i->id) ?? [null, $i->goodsReceipt?->customs_document_code, $i->goodsReceipt?->customs_document_number, $i->goodsReceipt?->customs_document_date?->format('d-m-Y')]), ...GoodsTraceItemColumns::values($i->product, $i->received_color, $i->received_size), $i->quantity, $i->product?->unit?->symbol ?: $i->product?->unit?->name]), 'note' => __('bc_reports.receipts_are_traced_through_lots_allocated_to_mo_transfers_received_quantit')],
            ['quantity_column' => 11, 'title' => __('bc_reports.3_warehouse_transfers_to_production'), 'headers' => [__('bc_reports.mo_no'), __('bc_reports.mis_no_material_order'), __('bc_reports.transfer_no'), ...GoodsTraceItemColumns::headings(), __('bc_reports.unit'), __('bc_reports.transfer_date'), __('bc_reports.transferred_quantity')],
                'rows' => $issues->map(fn ($i) => [$i->document?->request?->productionOrder?->number ?? $i->document?->rawMaterialOrder?->production_order_number, $i->document?->rawMaterialOrder?->number ?? $i->document?->request?->number, $i->document?->number, ...GoodsTraceItemColumns::issued($i), $i->product?->unit?->symbol ?: $i->product?->unit?->name, $i->document?->issue_date?->format('d-m-Y'), $i->quantity])],
            $traceDocuments->wipSection($company->id(), $ids),
            ['quantity_column' => 10, 'title' => __('bc_reports.5_finished_goods_completion'), 'headers' => [__('bc_reports.mo_no'), __('bc_reports.production_no'), __('bc_reports.production_date'), ...GoodsTraceItemColumns::headings(), __('bc_reports.unit'), __('bc_reports.produced_quantity_2')],
                'rows' => $finished->map(fn ($e) => [$e->productionOrder?->number, $e->finished_goods_number, $e->processed_at?->format('d-m-Y'), ...GoodsTraceItemColumns::values($product, $e->productionOrder?->line_color, $e->productionOrder?->line_size), $unit, $e->good_quantity])],
            ['quantity_column' => 14, 'title' => __('bc_reports.6_delivery_notes'), 'headers' => [__('bc_reports.mo_no'), __('bc_reports.issue_no_2'), __('bc_reports.issue_date_2'), __('bc_reports.submission_no'), __('bc_reports.customs_document'), __('bc_reports.customs_document_no'), __('bc_reports.customs_document_date'), ...GoodsTraceItemColumns::headings(), __('bc_reports.unit'), __('bc_reports.issued_quantity')],
                'rows' => $deliveries->map(fn ($i) => [$i->productionOrder?->number, $i->note?->number, $i->note?->sent_date?->format('d-m-Y'), ...($outgoingReferences->get($i->id) ?? [null, null, null, null]), ...GoodsTraceItemColumns::values($product, $i->productionOrder?->line_color, $i->productionOrder?->line_size), $unit, $i->quantity])],
        ];
        $quantity = $deliveries->sum('quantity');
        $data = compact('product', 'orders', 'selected', 'sections', 'quantity');
        if ($request->boolean('export')) return Excel::download(new \App\Exports\OutgoingGoodsTraceExport($data), 'lacak-pengeluaran-barang.xlsx');
        return view('super.reports.outgoing.trace-results', $data);
    }
}
