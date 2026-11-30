<?php

namespace App\Domain\Accounting\Queries;

use App\Domain\Companies\Services\CompanyContext;
use App\Models\ProductionOrder;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ProductionMaterialCostQuery
{
    public function __construct(private CompanyContext $company) {}

    public function orders(): EloquentBuilder
    {
        return ProductionOrder::query()->where('company_id', $this->company->id());
    }

    public function entries(string $number, ?string $from, ?string $to): Builder
    {
        $companyId = $this->company->id();
        $orderIds = $this->orders()->where('number', $number)->select('id');
        $headerIds = $this->orders()->where('number', $number)->whereNotNull('production_order_header_id')
            ->select('production_order_header_id');

        return DB::table('stock_movements as movement')
            ->join('material_issue_items as issued', 'issued.id', '=', 'movement.material_issue_item_id')
            ->join('material_issue_documents as mis', 'mis.id', '=', 'issued.material_issue_document_id')
            ->join('products as product', 'product.id', '=', 'movement.product_id')
            ->leftJoin('units as unit', 'unit.id', '=', 'product.unit_id')
            ->leftJoin('raw_material_order_items as raw', 'raw.id', '=', 'issued.raw_material_order_item_id')
            ->leftJoin('production_order_materials as material', 'material.id', '=', 'raw.production_order_material_id')
            ->leftJoin('material_requests as mr', 'mr.id', '=', 'mis.material_request_id')
            ->where('mis.company_id', $companyId)
            ->where('movement.movement_type', 'material_issue')
            ->where('movement.quantity', '<', 0)
            ->where(function (Builder $query) use ($orderIds, $headerIds) {
                $query->whereIn('material.production_order_id', clone $orderIds)
                    ->orWhere(fn (Builder $legacy) => $legacy->whereNull('issued.raw_material_order_item_id')->where(
                        fn (Builder $request) => $request->whereIn('mr.production_order_id', clone $orderIds)
                            ->orWhereIn('mr.production_order_header_id', $headerIds)
                    ));
            })
            ->when($from, fn (Builder $query) => $query->where('mis.issue_date', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('mis.issue_date', '<=', $to))
            ->select('movement.id', 'mis.number as mis_number', 'mis.issue_date', 'product.code', 'product.name',
                'product.color', 'product.size', 'movement.cost_amount')
            ->selectRaw('ABS(movement.quantity) as issued_quantity, COALESCE(unit.symbol, unit.name) as unit_name');
    }
}
