<?php

namespace App\Domain\Manufacturing\Queries;

use App\Models\{GoodsSentNote, GoodsSentNoteItem, ProductionOrder};
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class GoodsSentNoteTableQuery
{
    public function variantSummary(int $companyId, string $to): Builder
    {
        $until = CarbonImmutable::parse($to)->addDay()->toDateString();
        $finished = fn (Builder $entries) => $entries->where('stage', 'finishing')->where('processed_at', '<', $until);
        $items = GoodsSentNoteItem::query()->whereColumn('production_order_id', 'production_orders.id')
            ->whereHas('note', fn (Builder $notes) => $notes->where('company_id', $companyId)->where('sent_date', '<', $until));
        $approved = (clone $items)->whereHas('note', fn (Builder $notes) => $notes->where('approved_at', '<', $until));

        return ProductionOrder::query()->where('company_id', $companyId)
            ->select(['id', 'number', 'output_product_id', 'planned_quantity', 'order_color', 'order_size'])
            ->whereHas('stageEntries', $finished)
            ->with(['outputProduct:id,code,parent_product_id,color,size', 'outputProduct.parentProduct:id,code'])
            ->withSum(['stageEntries as finished_quantity' => $finished], 'good_quantity')
            ->addSelect([
                'recorded_quantity' => $items->selectRaw('SUM(quantity)'),
                'approved_quantity' => $approved->selectRaw('SUM(quantity)'),
            ])
            ->orderByDesc('number')->orderByDesc('id');
    }

    public function builder(int $companyId, ?string $from = null, ?string $to = null): Builder
    {
        return GoodsSentNote::query()->where('company_id', $companyId)
            ->when($from, fn ($q) => $q->whereDate('sent_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('sent_date', '<=', $to))
            ->with(['creator:id,name', 'items.productionOrder:id,number,buyer_po_number,customer_id', 'items.productionOrder.buyer:id,name', 'items.customer:id,name'])
            ->latest('sent_date')->latest('id');
    }

    public function eligibleOrders(int $companyId): Builder
    {
        $finished = DB::table('production_order_stage_entries')->selectRaw('production_order_id,SUM(good_quantity) as finished_qty')
            ->where('stage', 'finishing')->whereNull('deleted_at')->groupBy('production_order_id');
        $sent = DB::table('goods_sent_note_items')->join('goods_sent_notes', 'goods_sent_notes.id', '=', 'goods_sent_note_items.goods_sent_note_id')
            ->selectRaw('goods_sent_note_items.production_order_id,SUM(goods_sent_note_items.quantity) as sent_qty')
            ->whereNull('goods_sent_note_items.deleted_at')->whereNull('goods_sent_notes.deleted_at')->groupBy('goods_sent_note_items.production_order_id');
        return ProductionOrder::query()->where('production_orders.company_id', $companyId)
            ->joinSub($finished, 'finished', fn ($j) => $j->on('finished.production_order_id', '=', 'production_orders.id'))
            ->leftJoinSub($sent, 'sent', fn ($j) => $j->on('sent.production_order_id', '=', 'production_orders.id'))
            ->whereRaw('COALESCE(finished.finished_qty,0)>COALESCE(sent.sent_qty,0)')
            ->with(['outputProduct:id,code,name,style_code,unit_id,track_stock,parent_product_id,color,size,category_id', 'outputProduct.category:id,name', 'outputProduct.parentProduct:id,code', 'outputProduct.unit:id,name,symbol', 'buyer:id,name'])
            ->select(['production_orders.id', 'production_orders.company_id', 'production_orders.number', 'production_orders.buyer_po_number', 'production_orders.customer_id', 'production_orders.output_product_id', 'production_orders.style_code', 'production_orders.order_color', 'production_orders.order_size'])
            ->selectRaw('COALESCE(finished.finished_qty,0)-COALESCE(sent.sent_qty,0) as available_quantity')->latest('production_orders.created_at');
    }

    public function approvals(int $companyId, ?string $from = null, ?string $to = null): Builder
    {
        return GoodsSentNote::query()->where('company_id', $companyId)
            ->when($from, fn ($q) => $q->whereDate('sent_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('sent_date', '<=', $to))
            ->with(['approver:id,name', 'items.productionOrder:id,number,buyer_po_number,customer_id', 'items.productionOrder.buyer:id,name', 'items.customer:id,name', 'items.productionOrder.outputProduct:id,code,name,unit_id,style_code', 'items.productionOrder.outputProduct.unit:id,name,symbol'])
            ->latest('sent_date')->latest('id');
    }
}
