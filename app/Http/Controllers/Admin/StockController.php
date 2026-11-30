<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Inventory\Queries\StockBalanceQuery;
use App\Exports\StockBalancesExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StockFamilyTableRequest;
use App\Models\Product;
use App\Models\InventoryLot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class StockController extends Controller
{
    public function index(): View
    {
        return view('super.stocks.index');
    }

    public function dt(StockFamilyTableRequest $request, StockBalanceQuery $query): JsonResponse
    {
        $inputs = $request->validated();
        $page = $query->page($inputs['start'], $inputs['length'], trim($inputs['search']['value'] ?? ''));

        return response()->json([
            'draw' => (int) $inputs['draw'],
            'recordsTotal' => $page['total'],
            'recordsFiltered' => $page['filtered'],
            'data' => $page['rows'],
        ]);
    }

    public function scan(Request $request, StockBalanceQuery $query): View
    {
        $validated = $request->validate(['code' => ['nullable', 'string', 'max:255']]);
        $code = trim($validated['code'] ?? '');
        $rows = $code === '' ? collect() : $query->lookup($code);

        return view('super.stocks.scan', compact('code', 'rows'));
    }

    public function lots(Product $product): JsonResponse
    {
        abort_unless($product->track_stock, 404);
        $lots = InventoryLot::query()->where('product_id', $product->id)->where('current_quantity', '>', 0)
            ->with(['supplier:id,name', 'receiptItems.goodsReceipt:id,customs_document_code,customs_document_number,customs_document_date'])
            ->orderBy('received_at')->orderBy('id')->get();

        return response()->json($lots->map(fn (InventoryLot $lot) => [
            'lot_number' => $lot->lot_number,
            'received_at' => $lot->received_at?->format('d/m/Y H:i') ?? '—',
            'supplier' => $lot->supplier?->name ?? '—',
            'initial_quantity' => \App\Support\DisplayNumber::format((float) $lot->initial_quantity, 4),
            'current_quantity' => \App\Support\DisplayNumber::format((float) $lot->current_quantity, 4),
            'source_type' => $lot->source_type,
            'customs_documents' => $lot->receiptItems->map(fn ($item) => $item->goodsReceipt)
                ->filter(fn ($receipt) => $receipt?->customs_document_number)
                ->unique('customs_document_number')
                ->map(fn ($receipt) => trim(($receipt->customs_document_code ?: '') . ' ' . $receipt->customs_document_number . ' ' . ($receipt->customs_document_date?->format('d/m/Y') ?? '')))
                ->implode(', ') ?: '—',
        ]));
    }

    public function export()
    {
        return Excel::download(
            new StockBalancesExport(),
            'stok-barang-' . now()->format('Y-m-d-His') . '.xlsx',
        );
    }
}
