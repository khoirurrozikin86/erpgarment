@extends('layouts.admin')
@section('title', __('ui.general_purchase.title'))

@section('content')
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <h4 class="page-title mb-0">{{ __('ui.general_purchase.title') }}</h4>
        @can('general-purchase-order.create')
            <a class="btn btn-primary btn-sm" href="{{ route('super.general-purchase-orders.create') }}">{{ __('ui.general_purchase.create') }}</a>
        @endcan
    </div>
    <div class="card table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr>
                <th>{{ __('ui.common.po_number') }}</th>
                <th>{{ __('ui.common.supplier') }}</th>
                <th>{{ __('ui.common.date') }}</th>
                <th>{{ __('ui.common.status') }}</th>
                <th class="text-end">{{ __('ui.common.total') }} (Rp)</th>
            </tr></thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td><a href="{{ route('super.general-purchase-orders.show', $order) }}">{{ $order->number }}</a></td>
                        <td>{{ $order->supplier->name }}</td>
                        <td>{{ $order->order_date->toDateString() }}</td>
                        <td>{{ __('ui.general_purchase.statuses.' . $order->status) }}</td>
                        <td class="text-end">{{ \App\Support\DisplayNumber::format($order->total_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">{{ __('ui.general_purchase.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($orders->hasPages())
            <div class="card-footer">{{ $orders->links() }}</div>
        @endif
    </div>
@endsection
