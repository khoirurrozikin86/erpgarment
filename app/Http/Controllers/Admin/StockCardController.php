<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Inventory\Queries\InventoryReportQuery;
use App\Domain\Inventory\Queries\StockCardQuery;
use App\Domain\Inventory\Queries\StockFamilyPage;
use App\Exports\StockCardExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StockFamilyTableRequest;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;

class StockCardController extends Controller
{
    public function index(Request $request)
    {
        $product = null;
        if ($request->filled('product_id')) {
            $product = Product::query()
                ->where('track_stock', true)
                ->with('parentProduct:id,code')
                ->find($request->integer('product_id'));
        }

        return view('super.stock-card.index', ['initialProduct' => $product]);
    }

    public function productsDt(StockFamilyTableRequest $request, StockFamilyPage $families): JsonResponse
    {
        $inputs = $request->validated();
        $page = $families->get($inputs['start'], $inputs['length'], trim($inputs['search']['value'] ?? ''), searchDimensions: true);
        $rows = $families->productGroups($page['ids']->all())->map(function ($products) {
            $first = $products->first();
            $parent = $first->parentProduct ?? $first;
            return [
                'code' => $parent->code,
                'id' => $parent->id,
                'name' => $parent->name,
                'unit' => $first->unit?->symbol ?: $first->unit?->name,
                'detail_html' => view('super.stocks.partials.product-skus', compact('parent', 'products'))->render(),
            ];
        });

        return response()->json([
            'draw' => (int) $inputs['draw'],
            'recordsTotal' => $page['total'],
            'recordsFiltered' => $page['filtered'],
            'data' => $rows,
        ]);
    }

    public function dt(Request $request, StockCardQuery $query): JsonResponse
    {
        $filters = $request->validate([
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'family' => ['sometimes', 'boolean'],
            ...$this->dateRules($request),
        ]);

        return DataTables::eloquent($query->movements(
            isset($filters['product_id']) ? (int) $filters['product_id'] : null,
            $filters['from_date'] ?? now()->subMonthNoOverflow()->toDateString(),
            $filters['to_date'] ?? now()->toDateString(),
            (bool) ($filters['family'] ?? false),
        ))
            ->addColumn('parent_code', fn (StockMovement $movement) => $movement->product?->parentProduct?->code ?? $movement->product?->code ?? '—')
            ->addColumn('sku_code', fn (StockMovement $movement) => $movement->product?->code ?? '—')
            ->addColumn('sku_color', fn (StockMovement $movement) => $movement->product?->color ?? '—')
            ->addColumn('sku_size', fn (StockMovement $movement) => $movement->product?->size ?? '—')
            ->addColumn('reference_number', fn(StockMovement $movement) => $movement->subcontractMaterialIssueDocument?->number ?? $movement->goodsReceipt?->number ?? $movement->purchaseReturn?->number ?? $movement->stockOpname?->number ?? $movement->damagedItemDocument?->number ?? $movement->lostItemDocument?->number ?? $movement->materialRequestItem?->request?->number ?? $movement->materialIssueDocument?->number ?? $movement->nonProductionMaterialUsageDocument?->number ?? $movement->wipIssueDocument?->number ?? $movement->scrapReceiptDocument?->number ?? $movement->scrapIssueDocument?->number ?? $movement->productionReturnDocument?->number ?? $movement->productionOrderStageEntry?->packing_number ?? $movement->productionOrderStageEntry?->sewing_number ?? $movement->productionOrderStageEntry?->cutting_number ?? $movement->productionOrderStageEntry?->productionOrder?->number ?? '—')
            ->addColumn('movement_label', fn(StockMovement $movement) => match ($movement->movement_type) {
                'purchase_receipt' => '<span class="badge bg-success">Penerimaan Barang</span>',
                'purchase_return' => '<span class="badge bg-danger">Purchase Return</span>',
                'customer_return' => '<span class="badge bg-success">Customer Return</span>',
                'pos_void' => '<span class="badge bg-success">Void POS</span>',
                'stock_adjustment' => '<span class="badge bg-warning text-dark">Stock Opname</span>',
                'damaged_item', 'damaged_item_reversal' => '<span class="badge bg-danger">' . e(__('ui.damage.title')) . '</span>',
                'lost_item', 'lost_item_reversal' => '<span class="badge bg-warning text-dark">' . e(__('ui.lost.title')) . '</span>',
                'sales_delivery' => '<span class="badge bg-danger">Delivery</span>',
                'pos_sale' => '<span class="badge bg-danger">Penjualan POS</span>',
                'subcontract_receipt' => '<span class="badge bg-success">'.e(__('subcontract_receipt.title')).'</span>',
                'subcontract_material_issue' => '<span class="badge bg-warning text-dark">'.e(__(($movement->subcontractMaterialIssueDocument?->issue_kind === 'wip' ? 'subcontract_wip_issue' : 'subcontract_material_issue').'.title')).'</span>',
                'material_issue' => '<span class="badge bg-warning text-dark">' . e(__('ui.workflow.material_issue_movement')) . '</span>',
                'non_production_material_usage' => '<span class="badge bg-danger">' . e(__('ui.non_production_usage.title')) . '</span>',
                'non_production_material_usage_reversal' => '<span class="badge bg-success">' . e(__('ui.non_production_usage.reversal')) . '</span>',
                'wip_issue' => '<span class="badge bg-danger">' . e(__('ui.wip_issue.title')) . '</span>',
                'wip_issue_reversal' => '<span class="badge bg-success">' . e(__('ui.wip_issue.reversal')) . '</span>',
                'scrap_receipt' => '<span class="badge bg-success">' . e(__('ui.scrap_receipt.title')) . '</span>',
                'scrap_receipt_reversal' => '<span class="badge bg-warning text-dark">' . e(__('ui.scrap_receipt.updated')) . '</span>',
                'scrap_issue' => '<span class="badge bg-danger">' . e(__('ui.scrap_issue.title')) . '</span>',
                'scrap_issue_reversal' => '<span class="badge bg-success">' . e(__('ui.scrap_issue.deleted')) . '</span>',
                'production_return' => '<span class="badge bg-success">' . e(__('ui.production_return.receipt_title')) . '</span>',
                'production_return_reversal' => '<span class="badge bg-danger">' . e(__('ui.production_return.cancelled')) . '</span>',
                'production_output' => '<span class="badge bg-success">' . e(__('ui.workflow.production_output_movement')) . '</span>',
                'production_output_reversal' => '<span class="badge bg-danger">' . e(__('ui.packing.stock_reversal')) . '</span>',
                default => '<span class="badge bg-secondary">' . e(ucfirst(str_replace('_', ' ', $movement->movement_type))) . '</span>',
            })
            ->addColumn('lot_numbers', fn(StockMovement $movement) => $movement->lotAllocations
                ->map(fn ($allocation) => ($allocation->inventoryLot?->lot_number ?? '—') . ' (' . \App\Support\DisplayNumber::format(abs((float) $allocation->quantity), 4) . ')')
                ->implode(', ') ?: '—')
            ->addColumn('quantity_in', fn(StockMovement $movement) => (float) $movement->quantity > 0 ? \App\Support\DisplayNumber::format((float) $movement->quantity, 4) : '—')
            ->addColumn('quantity_out', fn(StockMovement $movement) => (float) $movement->quantity < 0 ? \App\Support\DisplayNumber::format(abs((float) $movement->quantity), 4) : '—')
            ->addColumn('balance_after', fn(StockMovement $movement) => \App\Support\DisplayNumber::format((float) $movement->quantity_after, 4))
            ->addColumn('unit_label', fn(StockMovement $movement) => $movement->product?->unit?->symbol ?: $movement->product?->unit?->name ?: '—')
            ->rawColumns(['movement_label'])
            ->toJson();
    }

    public function summary(Request $request, StockCardQuery $query, InventoryReportQuery $report): JsonResponse
    {
        $filters = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'family' => ['sometimes', 'boolean'],
            ...$this->dateRules($request),
        ]);
        $family = (bool) ($filters['family'] ?? false);
        $product = $this->selectedProduct($filters['product_id'], $family);
        $from = $filters['from_date'] ?? now()->subMonthNoOverflow()->toDateString();
        $to = $filters['to_date'] ?? now()->toDateString();
        $details = $family ? collect($query->familyDetails($product, $from, $to, $report)) : null;
        $balances = $family
            ? collect(['opening_balance', 'quantity_in', 'quantity_out', 'current_balance'])
                ->mapWithKeys(fn (string $field) => [$field => round($details->sum($field), 4)])->all()
            : $query->summary($product, $from, $to);

        return response()->json([
            'product' => trim($product->code . ' — ' . $product->name),
            'unit' => $product->unit?->symbol ?: $product->unit?->name ?: '',
            ...$balances,
            'details' => $details,
        ]);
    }

    public function export(Request $request, StockCardQuery $query)
    {
        $filters = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'family' => ['sometimes', 'boolean'],
            ...$this->dateRules($request),
        ]);
        $family = (bool) ($filters['family'] ?? false);
        $product = $this->selectedProduct($filters['product_id'], $family);

        $filenamePart = trim((string) preg_replace('/[^A-Za-z0-9._-]+/', '-', $product->code), '-_.') ?: 'barang';

        return Excel::download(
            new StockCardExport(
                (int) $product->id,
                $filters['from_date'] ?? now()->subMonthNoOverflow()->toDateString(),
                $filters['to_date'] ?? now()->toDateString(),
                $family,
            ),
            'stock-card-' . $filenamePart . '-' . now()->format('Y-m-d-His') . '.xlsx',
        );
    }

    private function selectedProduct(int $id, bool $family): Product
    {
        return Product::query()->with('unit:id,name,symbol')
            ->when($family, fn ($product) => $product->whereNull('parent_product_id')->where(fn ($items) =>
                $items->where('track_stock', true)->orWhereHas('variants', fn ($variants) => $variants->where('track_stock', true))),
                fn ($product) => $product->where('track_stock', true))
            ->findOrFail($id);
    }

    private function dateRules(Request $request): array
    {
        return [
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', function ($attribute, $value, $fail) use ($request) {
                if ($value && $request->input('from_date') && $value < $request->input('from_date')) {
                    $fail('Tanggal akhir harus sama atau setelah tanggal awal.');
                }
            }],
        ];
    }
}
