<?php
namespace App\Domain\Manufacturing\Queries;

use App\Models\{ProductionOrder,ProductionOrderStageEntry};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class SewingTableQuery
{
    public function builder(int $companyId, ?string $from = null, ?string $to = null): Builder
    {
        return ProductionOrderStageEntry::query()->where('stage', 'sewing')
            ->whereDate('processed_at', '>=', $from ?: '1000-01-01')->whereDate('processed_at', '<=', $to ?: '9999-12-31')
            ->whereHas('productionOrder', fn (Builder $q) => $q->where('company_id', $companyId))
            ->with(['productionOrder:id,company_id,number,buyer_po_number,output_product_id,planned_quantity,style_code', 'productionOrder.stageEntries' => fn ($q) => $q->where('stage', 'cutting')->select('id','production_order_id','good_quantity'), 'productionOrder.outputProduct:id,code,name,style_code,unit_id,color,size,parent_product_id', 'productionOrder.outputProduct.parentProduct:id,code','productionOrder.outputProduct.unit:id,name,symbol', 'processor:id,name', 'materialProduct:id,code,name,unit_id', 'materialProduct.unit:id,name,symbol'])
            ->select('production_order_stage_entries.*')->latest('processed_at');
    }

    public function productionOrders(int $companyId): Builder
    {
        $cut = DB::table('production_order_stage_entries')->selectRaw('production_order_id, SUM(good_quantity) as cut_qty')->where('stage', 'cutting')->whereNull('deleted_at')->groupBy('production_order_id');
        $sew = DB::table('production_order_stage_entries')->selectRaw('production_order_id, SUM(input_quantity) as sew_qty')->where('stage', 'sewing')->whereNull('deleted_at')->groupBy('production_order_id');
        $outside = app(\App\Domain\Subcontract\Services\SubcontractProductionWip::class)->outstandingByOrder($companyId, 'cutting');
        $available = 'COALESCE(cut_stage.cut_qty, 0) - COALESCE(sew_stage.sew_qty, 0) - COALESCE(outside.quantity, 0)';
        return ProductionOrder::query()->where('production_orders.company_id', $companyId)->where('production_orders.status', 'in_progress')
            ->joinSub($cut, 'cut_stage', fn ($join) => $join->on('cut_stage.production_order_id', '=', 'production_orders.id'))
            ->leftJoinSub($sew, 'sew_stage', fn ($join) => $join->on('sew_stage.production_order_id', '=', 'production_orders.id'))
            ->leftJoinSub($outside, 'outside', fn ($join) => $join->on('outside.production_order_id', '=', 'production_orders.id'))
            ->whereRaw($available.' > 0')
            ->with(['outputProduct:id,code,name,style_code,unit_id,color,size,parent_product_id,category_id', 'outputProduct.category:id,name', 'outputProduct.parentProduct:id,code', 'outputProduct.unit:id,name,symbol', 'materials' => fn ($materials) => $materials->forSewing(), 'materials.product:id,code,name,unit_id', 'materials.product.unit:id,name,symbol'])
            ->select(['production_orders.id', 'production_orders.company_id', 'production_orders.number', 'production_orders.buyer_po_number', 'production_orders.output_product_id', 'production_orders.style_code', 'production_orders.planned_quantity', 'production_orders.status'])
            ->selectRaw($available.' as available_cutting_quantity')
            ->latest('production_orders.created_at');
    }
}
