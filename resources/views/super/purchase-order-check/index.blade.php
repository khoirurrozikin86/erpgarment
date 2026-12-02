@extends('layouts.admin')

@section('title', __('purchase_order_check.title'))

@section('content')
<div class="card">
    <div class="card-header"><h5 class="mb-0">{{ __('purchase_order_check.title') }}</h5></div>
    <div class="card-body">
        <table id="purchase-order-check" class="table table-sm table-bordered table-hover align-middle" style="width: 100%">
            <thead>
                <tr>
                    <th>{{ __('ui.common.no') }}</th>
                    <th>{{ __('ui.common.action') }}</th>
                    <th>{{ __('ui.common.status') }}</th>
                    <th>{{ __('purchase_order_check.po_number') }}</th>
                    <th>{{ __('ui.common.date') }}</th>
                    <th>{{ __('ui.common.supplier') }}</th>
                </tr>
            </thead>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        $('#purchase-order-check').DataTable({
            language: @include('admin.partials.datatable-language'),
            processing: true,
            serverSide: true,
            scrollX: true,
            ajax: @json(route('super.purchase-order-check.dt')),
            order: [[4, 'desc']],
            drawCallback: () => window.feather?.replace(),
            columns: [
                {data: 'id', orderable: false, searchable: false, render: (value, type, row, meta) => meta.settings._iDisplayStart + meta.row + 1},
                {data: 'actions', orderable: false, searchable: false},
                {data: 'status_label', orderable: false, searchable: false},
                {data: 'number', name: 'purchase_orders.number', className: 'text-nowrap'},
                {data: 'order_date', name: 'purchase_orders.order_date', defaultContent: '—', className: 'text-nowrap'},
                {data: 'supplier_name', name: 'supplier.name'},
            ],
        });
    });
</script>
@endpush
