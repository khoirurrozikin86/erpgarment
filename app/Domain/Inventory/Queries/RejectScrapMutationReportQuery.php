<?php

namespace App\Domain\Inventory\Queries;

use Illuminate\Database\Eloquent\Builder;

class RejectScrapMutationReportQuery extends MaterialMutationReportQuery
{
    protected function products(array $filters): Builder
    {
        return app(InventoryReportQuery::class)->builder($filters['from_date'], $filters['to_date'])
            ->addSelect(['products.color', 'products.size'])
            ->where('product_type', 'stock')
            ->whereHas('category', fn (Builder $q) => $q->whereIn('code', ['WASTE', 'REJECT']));
    }
}
