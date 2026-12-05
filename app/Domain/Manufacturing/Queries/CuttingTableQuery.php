<?php
namespace App\Domain\Manufacturing\Queries;

use App\Models\{ProductionOrder,ProductionOrderStageEntry};
use Illuminate\Database\Eloquent\Builder;

class CuttingTableQuery
{
    public function variantSummary(int $companyId, string $to): Builder
    {
        $cutting = fn (Builder $entries) => $entries->where('stage', 'cutting')->whereDate('processed_at', '<=', $to);
        $sewing = fn (Builder $entries) => $entries->where('stage', 'sewing')->whereDate('processed_at', '<=', $to);

        $outside = app(\App\Domain\Subcontract\Services\SubcontractProductionWip::class)
            ->outstandingByOrder($companyId, 'cutting', $to);
        return ProductionOrder::query()->where('company_id', $companyId)
            ->leftJoinSub($outside, 'outside', fn ($join) => $join->on('outside.production_order_id', '=', 'production_orders.id'))
            ->select(['id', 'number', 'output_product_id', 'order_color', 'order_size', 'planned_quantity'])
            ->selectRaw('COALESCE(outside.quantity, 0) AS outside_quantity')
            ->whereHas('stageEntries', $cutting)
            ->with('outputProduct:id,code,color,size')
            ->withSum(['stageEntries as cutting_good' => $cutting], 'good_quantity')
            ->withSum(['stageEntries as cutting_reject' => $cutting], 'rejected_quantity')
            ->withSum(['stageEntries as sewing_input' => $sewing], 'input_quantity');
    }

    public function builder(int $companyId,?string $from=null,?string $to=null): Builder
    {
        return ProductionOrderStageEntry::query()->where('stage','cutting')
            ->whereDate('processed_at','>=',$from ?: '1000-01-01')->whereDate('processed_at','<=',$to ?: '9999-12-31')
            ->whereHas('productionOrder',fn(Builder $q)=>$q->where('company_id',$companyId))
            ->with(['productionOrder:id,company_id,number,buyer_po_number,output_product_id,planned_quantity,style_code','productionOrder.outputProduct:id,code,name,style_code,unit_id,color,size,parent_product_id','productionOrder.outputProduct.parentProduct:id,code','productionOrder.outputProduct.unit:id,name,symbol','processor:id,name','materialProduct:id,code,name,unit_id','materialProduct.unit:id,name,symbol'])
            ->select('production_order_stage_entries.*')->latest('processed_at');
    }
    public function productionOrders(int $companyId): Builder
    {
        $firstRows = ProductionOrder::query()->selectRaw('MIN(id)')
            ->where('company_id',$companyId)
            ->whereIn('status',['released','in_progress'])
            ->groupBy('number');

        return ProductionOrder::query()->where('company_id',$companyId)
            ->whereIn('status',['released','in_progress'])
            ->whereIn('id',$firstRows)
            ->with(['outputProduct:id,code,name,style_code,unit_id,color,size,parent_product_id,category_id', 'outputProduct.category:id,name','outputProduct.parentProduct:id,code','outputProduct.unit:id,name,symbol','materials.product:id,code,name,unit_id'])
            ->select(['id','company_id','number','buyer_po_number','output_product_id','planned_quantity','status'])->latest('created_at');
    }
}
