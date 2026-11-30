@extends('layouts.admin')
@section('title', $order->number)

@section('content')
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <h4 class="page-title mb-0">{{ $order->number }}</h4>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary btn-sm" href="{{ route('super.general-purchase-orders.pdf', $order) }}" target="_blank" rel="noopener">{{ __('ui.modules.view_pdf') }}</a>
            @if (in_array($order->status, ['issued', 'partially_received'], true))
                @can('goods-receipts.create')
                    <a class="btn btn-outline-primary btn-sm" href="{{ route('super.goods-receipts.create') }}">{{ __('ui.common.goods_receipt') }}</a>
                @endcan
            @endif
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('super.general-purchase-orders.index') }}">{{ __('ui.common.back') }}</a>
        </div>
    </div>
    @include('super.general-purchase-orders.feedback')
    <div class="card mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-4">{{ __('ui.common.supplier') }}</dt><dd class="col-sm-8">{{ $order->supplier->name }}</dd>
                <dt class="col-sm-4">{{ __('ui.common.date') }}</dt><dd class="col-sm-8">{{ $order->order_date->toDateString() }}</dd>
                <dt class="col-sm-4">{{ __('ui.common.status') }}</dt><dd class="col-sm-8">{{ __('ui.general_purchase.statuses.' . $order->status) }}</dd>
                <dt class="col-sm-4">{{ __('ui.general_purchase.delivery_date') }}</dt><dd class="col-sm-8">{{ $order->expected_delivery_at?->toDateString() ?? '—' }}</dd>
                <dt class="col-sm-4">{{ __('ui.general_purchase.payment_terms') }}</dt><dd class="col-sm-8">{{ $order->payment_terms ?: '—' }}</dd>
                <dt class="col-sm-4">{{ __('ui.common.notes') }}</dt><dd class="col-sm-8">{{ $order->notes ?: '—' }}</dd>
            </dl>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>
                    <th>{{ __('ui.common.item_name') }}</th>
                    <th>{{ __('ui.common.unit') }}</th>
                    <th class="text-end">{{ __('ui.common.quantity') }}</th>
                    <th class="text-end">{{ __('ui.general_purchase.received_qty') }}</th>
                    <th class="text-end">{{ __('ui.common.unit_price') }} (Rp)</th>
                    <th class="text-end">{{ __('ui.common.total') }} (Rp)</th>
                </tr></thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>{{ $item->product->code }} — {{ $item->product->name }}</td>
                            <td>{{ $item->product->unit?->symbol ?: ($item->product->unit?->name ?? '—') }}</td>
                            <td class="text-end">{{ \App\Support\DisplayNumber::format($item->quantity, 4) }}</td>
                            <td class="text-end">{{ \App\Support\DisplayNumber::format($item->received_quantity, 4) }}</td>
                            <td class="text-end">{{ \App\Support\DisplayNumber::format($item->unit_price, 2) }}</td>
                            <td class="text-end">{{ \App\Support\DisplayNumber::format($item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot><tr>
                    <th colspan="5" scope="row">{{ __('ui.common.total') }}</th>
                    <td class="text-end fw-semibold">{{ \App\Support\DisplayNumber::format($order->total_amount, 2) }}</td>
                </tr></tfoot>
            </table>
        </div>
        @if ($order->status === 'draft')
            @can('general-purchase-order.issue')
                <form method="POST" action="{{ route('super.general-purchase-orders.issue', $order) }}" class="card-footer text-end">
                    @csrf
                    <button type="submit" class="btn btn-primary">{{ __('ui.general_purchase.issue') }}</button>
                </form>
            @endcan
        @endif
    </div>
    @if ($order->goodsReceipts->isNotEmpty())
        <div class="card">
            <div class="card-header">{{ __('ui.common.goods_receipt') }}</div>
            <ul class="list-group list-group-flush">
                @foreach ($order->goodsReceipts as $receipt)
                    <li class="list-group-item">{{ $receipt->number }} · {{ $receipt->received_at->toDateString() }}</li>
                @endforeach
            </ul>
        </div>
    @endif
@endsection
