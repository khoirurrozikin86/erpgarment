@extends('layouts.admin')

@section('title', __('purchase_order_check.title'))

@section('content')
<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="mb-0">{{ __('purchase_order_check.title') }} — {{ $order->number }}</h5>
        <a href="{{ route('super.purchase-order-check.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('ui.common.back') }}</a>
    </div>
    <div class="card-body">
        <dl class="d-flex flex-wrap gap-4 mb-3">
            <div><dt>{{ __('ui.common.supplier') }}</dt><dd class="mb-0">{{ $order->supplier?->name ?? __('ui.workflow.deleted_supplier') }}</dd></div>
            <div><dt>{{ __('ui.common.date') }}</dt><dd class="mb-0">{{ $order->order_date?->format('d/m/Y') ?? '—' }}</dd></div>
            <div><dt>{{ __('ui.common.status') }}</dt><dd class="mb-0">@include('super.purchase-orders.partials.status', ['status' => $order->status])</dd></div>
        </dl>
        <div class="table-responsive">
            <table class="table table-sm table-bordered table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ __('variants.stock_parent_code') }}</th>
                        <th>{{ __('variants.stock_sku') }}</th>
                        <th>{{ __('ui.common.item_name') }}</th>
                        <th>{{ __('ui.workflow.color') }}</th>
                        <th>{{ __('ui.workflow.size') }}</th>
                        <th>{{ __('ui.common.unit') }}</th>
                        <th class="text-end">{{ __('purchase_order_check.ordered') }}</th>
                        <th class="text-end">{{ __('purchase_order_check.received') }}</th>
                        <th class="text-end">{{ __('purchase_order_check.remaining') }}</th>
                        <th>{{ __('ui.common.status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td class="text-nowrap">{{ $item['parent_code'] ?? '—' }}</td>
                            <td class="text-nowrap">{{ $item['sku_code'] ?? '—' }}</td>
                            <td>{{ $item['name'] }}</td>
                            <td>{{ $item['color'] ?? '—' }}</td>
                            <td>{{ $item['size'] ?? '—' }}</td>
                            <td>{{ $item['unit'] ?? '—' }}</td>
                            @foreach (['ordered', 'received', 'remaining'] as $quantity)
                                <td class="text-end text-nowrap">{{ \App\Support\DisplayNumber::format($item[$quantity], 4) }}</td>
                            @endforeach
                            <td class="text-nowrap">@include('super.purchase-orders.partials.status', ['status' => $item['status']])</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted">{{ __('ui.common.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
