@extends('layouts.admin')

@section('title', __('product_qr.item_detail'))

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center gap-2">
        <h5 class="mb-0">{{ __('product_qr.item_detail') }}</h5>
        <a href="{{ route('super.products.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('ui.common.back') }}</a>
    </div>
    <div class="card-body">
        <h6 class="mb-3">{{ $product->name }}</h6>
        <dl class="row mb-0">
            @foreach ([
                'variants.stock_parent_code' => $product->parentProduct?->code ?? $product->code,
                'variants.stock_sku' => $product->parent_product_id ? $product->code : null,
                'ui.wip_issue.category' => $product->category?->name,
                'ui.workflow.color' => $product->color,
                'ui.workflow.size' => $product->size,
                'ui.common.unit' => $product->unit?->symbol ?: $product->unit?->name,
            ] as $label => $value)
                <dt class="col-sm-4">{{ __($label) }}</dt>
                <dd class="col-sm-8">{{ $value ?: '—' }}</dd>
            @endforeach
        </dl>
        @if ($product->track_stock)
            @can('stock-card.view')
                <a href="{{ route('super.stock-card.index', ['product_id' => $product->id]) }}" class="btn btn-primary btn-sm mt-2">{{ __('ui.common.stock_card') }}</a>
            @endcan
        @endif
    </div>
</div>
@endsection
