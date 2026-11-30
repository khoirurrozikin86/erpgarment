@extends('layouts.admin')
@section('title', __('ui.direct_purchase.title'))

@section('content')
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <h4 class="page-title mb-0">{{ __('ui.direct_purchase.title') }}</h4>
        @can('direct-purchase.create')
            <a class="btn btn-primary btn-sm" href="{{ route('super.direct-purchases.create') }}">{{ __('ui.direct_purchase.create') }}</a>
        @endcan
    </div>
    @if (session('direct_purchase_saved'))
        <div class="alert alert-success" role="status">{{ session('direct_purchase_saved') }}</div>
    @endif
    <div class="card table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr>
                <th>{{ __('ui.common.goods_receipt') }}</th>
                <th>{{ __('ui.common.supplier') }}</th>
                <th>{{ __('ui.common.invoice_number') }}</th>
                <th>{{ __('ui.common.received_date') }}</th>
                <th>{{ __('ui.common.status') }}</th>
                <th class="text-end">{{ __('ui.common.total') }} (Rp)</th>
            </tr></thead>
            <tbody>
                @forelse ($receipts as $receipt)
                    <tr>
                        <td>
                            @can('goods-receipts.view')
                                <a href="{{ route('super.goods-receipts.pdf', $receipt) }}" target="_blank" rel="noopener">{{ $receipt->number }}</a>
                            @else
                                {{ $receipt->number }}
                            @endcan
                        </td>
                        <td>{{ $receipt->supplier->name }}</td>
                        <td>{{ $receipt->invoice_number }}</td>
                        <td>{{ $receipt->received_at->toDateString() }}</td>
                        <td>{{ $receipt->status === 'approved' ? __('ui.workflow.approval_approved') : __('ui.workflow.approval_pending') }}</td>
                        <td class="text-end">{{ \App\Support\DisplayNumber::format($receipt->items_sum_line_total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">{{ __('ui.direct_purchase.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($receipts->hasPages())
            <div class="card-footer">{{ $receipts->links() }}</div>
        @endif
    </div>
@endsection
