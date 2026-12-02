<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use App\Support\PrintableDocumentPdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProductQrLabelController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate($this->filterRules());

        return view('super.products.qr-labels', [
            'filters' => $filters,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'products' => $this->products($filters)->paginate(25)->withQueryString(),
        ]);
    }

    public function print(Request $request)
    {
        $data = $request->validate([
            ...$this->filterRules(),
            'selection' => ['required', 'in:checked,filtered'],
            'product_ids' => ['required_if:selection,checked', 'array'],
            'product_ids.*' => ['integer', 'min:1', 'distinct'],
            'copies' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $products = $this->products($data);
        if ($data['selection'] === 'checked') {
            $products->whereIntegerInRaw('products.id', $data['product_ids']);
        }

        $writer = new Writer(new ImageRenderer(new RendererStyle(240, 4), new SvgImageBackEnd()));
        $labels = [];
        foreach ($products->cursor() as $product) {
            $image = 'data:image/svg+xml;base64,'.base64_encode($writer->writeString($product->code));
            for ($copy = 0; $copy < $data['copies']; $copy++) {
                $labels[] = ['product' => $product, 'image' => $image];
            }
        }

        if ($labels === []) {
            throw ValidationException::withMessages(['product_ids' => __('product_qr.no_items')]);
        }

        return app(PrintableDocumentPdf::class)->loadView('super.products.qr-labels-pdf', ['pages' => array_chunk($labels, 21)])
            ->setPaper('a4')
            ->stream('qr-item-labels.pdf');
    }

    public function show(Product $product)
    {
        $product->load(['parentProduct:id,code', 'category:id,name', 'unit:id,name,symbol']);

        return view('super.products.qr-detail', compact('product'));
    }

    private function filterRules(): array
    {
        return [
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'q' => ['nullable', 'string', 'max:150'],
        ];
    }

    private function products(array $filters): Builder
    {
        return Product::query()
            ->doesntHave('variants')
            ->leftJoin('products as label_parent', 'label_parent.id', '=', 'products.parent_product_id')
            ->leftJoin('categories as label_category', 'label_category.id', '=', 'products.category_id')
            ->select(['products.id', 'products.code', 'products.name', 'products.color', 'products.size', 'products.parent_product_id'])
            ->addSelect(['label_parent.code as parent_code', 'label_category.name as category_name'])
            ->when($filters['category_id'] ?? null, fn (Builder $query, $category) => $query->where('products.category_id', $category))
            ->when(filled($filters['q'] ?? null), function (Builder $query) use ($filters) {
                $search = '%'.trim($filters['q']).'%';
                $query->where(fn (Builder $query) => $query
                    ->whereLike('products.name', $search)
                    ->orWhereLike('products.code', $search)
                    ->orWhereLike('label_parent.code', $search)
                    ->orWhereLike('label_parent.name', $search));
            })
            ->orderBy('label_category.name')
            ->orderByRaw('COALESCE(label_parent.code, products.code)')
            ->orderBy('products.color')
            ->orderBy('products.size')
            ->orderBy('products.id');
    }
}
