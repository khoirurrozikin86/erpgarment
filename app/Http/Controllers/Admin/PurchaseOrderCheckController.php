<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Manufacturing\Services\RawMaterialOrderGroups;
use App\Domain\Purchasing\Queries\PurchaseOrderTableQuery;
use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class PurchaseOrderCheckController extends Controller
{
    public function index(): View
    {
        return view('super.purchase-order-check.index');
    }

    public function datatable(): JsonResponse
    {
        $orders = PurchaseOrder::query()
            ->select(['purchase_orders.id', 'purchase_orders.number', 'purchase_orders.order_date', 'purchase_orders.status', 'purchase_orders.supplier_id'])
            ->with('supplier:id,name');

        return DataTables::eloquent($orders)
            ->editColumn('order_date', fn (PurchaseOrder $order) => $order->order_date?->format('d/m/Y'))
            ->addColumn('supplier_name', fn (PurchaseOrder $order) => $order->supplier?->name ?? __('ui.workflow.deleted_supplier'))
            ->addColumn('status_label', fn (PurchaseOrder $order) => view('super.purchase-orders.partials.status', ['status' => $order->status])->render())
            ->addColumn('actions', function (PurchaseOrder $order) {
                $url = e(route('super.purchase-order-check.show', $order));
                $label = e(__('ui.common.detail'));

                return '<a class="btn btn-link btn-sm p-0" href="'.$url.'" title="'.$label.'" aria-label="'.$label.'">'
                    .'<i data-feather="eye" class="icon-sm" aria-hidden="true"></i></a>';
            })
            ->rawColumns(['status_label', 'actions'])
            ->toJson();
    }

    public function show(PurchaseOrder $purchaseOrder, PurchaseOrderTableQuery $orders, RawMaterialOrderGroups $materialGroups): View
    {
        $order = $orders->details($purchaseOrder);
        $order->loadMissing([
            'items.product.parentProduct:id,code',
            'items.product.variants:id,parent_product_id,code,variant_key',
        ]);

        $items = $order->items->map(function (PurchaseOrderItem $item) use ($order, $materialGroups) {
            $product = $item->product;
            $request = $item->purchaseRequestItem?->materialRequestItem;
            $color = trim($request?->color ?? '') ?: ($product?->parent_product_id ? $product->color : null);
            $size = trim($request?->size ?? '') ?: ($product?->parent_product_id ? $product->size : null);
            $received = (float) $item->received_quantity;
            $ordered = (float) $item->quantity;
            $remaining = max(0, round($ordered - $received, 4));

            return [
                ...$materialGroups->itemCodes($product, $color, $size),
                'name' => $product?->name ?? __('ui.workflow.deleted_item'),
                'color' => $color,
                'size' => $size,
                'unit' => $product?->unit?->symbol ?: $product?->unit?->name,
                'ordered' => $ordered,
                'received' => $received,
                'remaining' => $remaining,
                'status' => match (true) {
                    in_array($order->status, ['draft', 'cancelled'], true) => $order->status,
                    $remaining <= 0 => 'received',
                    $received > 0 => 'partially_received',
                    default => 'issued',
                },
            ];
        });

        return view('super.purchase-order-check.show', compact('order', 'items'));
    }
}
