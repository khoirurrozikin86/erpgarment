<?php

namespace App\Domain\Inventory\Queries;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StockBalanceQuery
{
    public function builder(bool $includeGlobalBalance = true): Builder
    {
        return Product::query()
            ->where('track_stock', true)
            ->with(['category:id,name', 'unit:id,name,symbol', 'stock:id,product_id,quantity', 'parentProduct:id,code,name,min_stock,reorder_point'])
            ->with(['stockMovements' => fn ($movements) => $movements->withTransactionDimensions()])
            ->select([
                'id', 'code', 'name', 'category_id', 'unit_id', 'parent_product_id',
                'min_stock', 'max_stock', 'reorder_point', 'track_stock', 'color', 'size',
            ])
            ->when($includeGlobalBalance, fn (Builder $query) => $query->addSelect(['global_quantity' => DB::table('product_stocks as balances')
                ->join('products as family', 'family.id', '=', 'balances.product_id')
                ->where(fn ($family) => $family
                    ->whereRaw('family.id = COALESCE(products.parent_product_id, products.id)')
                    ->orWhereRaw('family.parent_product_id = COALESCE(products.parent_product_id, products.id)'))
                ->selectRaw('SUM(balances.quantity)')]))
            ->orderBy('name');
    }

    public function page(int $start, int $length, string $search): array
    {
        $query = $this->builder(includeGlobalBalance: false);
        $total = (clone $query)->count();
        $filtered = $total;

        if ($search !== '') {
            $pattern = '%'.$search.'%';
            $query->where(fn (Builder $sku) => $sku->where('code', 'like', $pattern)
                ->orWhere('name', 'like', $pattern)->orWhere('color', 'like', $pattern)->orWhere('size', 'like', $pattern)
                ->orWhereHas('parentProduct', fn (Builder $parent) => $parent->where('code', 'like', $pattern)->orWhere('name', 'like', $pattern)));
            $filtered = (clone $query)->count();
        }

        $rows = $query->reorder()->orderByRaw('COALESCE((SELECT parent.code FROM products AS parent WHERE parent.id = products.parent_product_id), products.code)')
            ->orderBy('code')->orderBy('id')->offset($start)->limit($length)->get()->map($this->stockRow(...));

        return compact('total', 'filtered', 'rows');
    }

    public function lookup(string $code): Collection
    {
        $product = Product::query()->where('code', $code)->first(['id', 'code']);

        if ($product === null) {
            return collect();
        }

        return $this->builder(includeGlobalBalance: false)
            ->where(fn (Builder $items) => $items->whereKey($product->id)->orWhere('parent_product_id', $product->id))
            ->reorder()->orderBy('code')->orderBy('id')->get()->map($this->stockRow(...));
    }

    private function stockRow(Product $product): array
    {
        $dimensions = StockMovementDimensions::summarize($product->stockMovements);
        $quantity = (float) ($product->stock?->quantity ?? 0);
        $threshold = $this->threshold($product);

        return [
            'id' => $product->id,
            'parent_code' => $product->parentProduct?->code ?? $product->code,
            'code' => $product->code,
            'name' => $product->name,
            'color' => filled($product->color) ? $product->color : $dimensions['color'],
            'size' => filled($product->size) ? $product->size : $dimensions['size'],
            'category' => $product->category?->name,
            'unit' => $product->unit?->symbol ?: $product->unit?->name,
            'quantity' => $quantity,
            'threshold' => $threshold,
            'status' => $this->status($quantity, $threshold),
        ];
    }

    private function threshold(Product $product): float
    {
        return (float) ($product->reorder_point > 0 ? $product->reorder_point : $product->min_stock);
    }

    private function status(float $quantity, float $threshold): string
    {
        return match (true) {
            $quantity <= 0 => 'out_of_stock',
            $threshold > 0 && $quantity <= $threshold => 'low_stock',
            default => 'safe_stock',
        };
    }
}
