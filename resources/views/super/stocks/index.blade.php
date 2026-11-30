@extends('layouts.admin')

@section('title', __('ui.nav.stocks'))

@section('breadcrumb')
    <nav class="page-breadcrumb"><ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="#">{{ __('ui.common.inventory') }}</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ __('ui.nav.stocks') }}</li>
    </ol></nav>
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div><h4 class="page-title mb-1">{{ __('ui.nav.stocks') }}</h4><span class="text-muted">{{ __('variants.stock_variant_balance_hint') }}</span></div>
        <div class="d-flex gap-2">
            <a href="{{ route('super.stocks.export') }}" class="btn btn-outline-success btn-sm"><i data-feather="download" class="icon-sm me-1"></i>{{ __('ui.common.export_excel') }}</a>
            @can('stock-opnames.create')
                <a href="{{ route('super.stock-opnames.create') }}" class="btn btn-primary btn-sm"><i data-feather="clipboard" class="icon-sm me-1"></i>{{ __('ui.common.create_stock_count') }}</a>
            @endcan
        </div>
    </div>

    <div class="card"><div class="card-body"><div class="table-responsive">
        <table id="stock-balances-table" class="table table-bordered table-hover align-middle w-100">
            <thead>
                <tr>
                    <th>{{ __('ui.common.no') }}</th>
                    <th>{{ __('variants.stock_parent_code') }}</th>
                    <th>{{ __('variants.stock_sku') }}</th>
                    <th>{{ __('ui.common.item_name') }}</th>
                    <th>{{ __('ui.workflow.color') }}</th>
                    <th>{{ __('ui.workflow.size') }}</th>
                    <th>{{ __('ui.common.category') }}</th>
                    <th>{{ __('ui.common.unit') }}</th>
                    <th class="text-end">{{ __('variants.stock_sku_balance') }}</th>
                    <th class="text-end">{{ __('ui.workflow.reorder_point') }}</th>
                    <th>{{ __('ui.common.status') }}</th>
                    <th>{{ __('ui.workflow.lot_roll') }}</th>
                </tr>
            </thead>
        </table>
    </div></div></div>

    @include('super.stocks.partials.lots-modal')
@endsection

@push('scripts')
    <script>
        $(function() {
            const formatQuantity = new Intl.NumberFormat(@json(app()->getLocale()), {maximumFractionDigits: 4});
            const text = $.fn.dataTable.render.text();
            const statuses = {
                safe_stock: ['bg-success', @json(__('ui.modules.safe_stock'))],
                low_stock: ['bg-warning text-dark', @json(__('ui.modules.low_stock'))],
                out_of_stock: ['bg-danger', @json(__('ui.modules.out_of_stock'))],
            };
            const stockCardUrl = @js(auth()->user()->can('stock-card.view') ? route('super.stock-card.index') : null);
            const lotsUrl = @js(route('super.stocks.lots', ['product' => '__ID__']));
            $('#stock-balances-table').DataTable({
                processing: true,
                serverSide: true,
                ordering: false,
                responsive: false,
                pageLength: 10,
                lengthMenu: [10, 25, 50, 100],
                searchDelay: 350,
                ajax: @json(route('super.stocks.dt')),
                columns: [
                    {data: null, searchable: false, render: (data, type, row, meta) => meta.row + meta.settings._iDisplayStart + 1},
                    {data: 'parent_code', className: 'text-nowrap', render: text},
                    {data: 'code', className: 'text-nowrap', render: (value, type, row) => {
                        if (type !== 'display') return value;
                        if (!stockCardUrl) return text.display(value);

                        const url = new URL(stockCardUrl, window.location.origin);
                        url.searchParams.set('product_id', row.id);
                        return $('<a>').attr('href', url.href).text(value).prop('outerHTML');
                    }},
                    {data: 'name', render: text},
                    {data: 'color', render: text},
                    {data: 'size', render: text},
                    {data: 'category', defaultContent: '—', searchable: false, render: text},
                    {data: 'unit', defaultContent: '—', searchable: false, render: text},
                    {data: 'quantity', className: 'text-end fw-semibold', searchable: false, render: value => formatQuantity.format(value)},
                    {data: 'threshold', className: 'text-end', searchable: false, render: value => formatQuantity.format(value)},
                    {data: 'status', searchable: false, render: status => {
                        const [badge, label] = statuses[status];
                        return $('<span class="badge">').addClass(badge).text(label).prop('outerHTML');
                    }},
                    {data: null, searchable: false, render: (data, type, row) => $('<button type="button" class="btn btn-outline-primary btn-sm text-nowrap view-item-lots">')
                        .attr({'data-lots-url': lotsUrl.replace('__ID__', row.id), 'data-name': row.name})
                        .text(@js(__('ui.workflow.view_lots'))).prop('outerHTML')},
                ],
                language: {
                    processing: @json(__('ui.workflow.data_processing')),
                    search: @json(__('ui.common.search')),
                    emptyTable: @json(__('ui.modules.no_tracked_items')),
                    zeroRecords: @json(__('ui.workflow.no_matching_data')),
                    lengthMenu: @json(__('ui.workflow.show_entries')),
                    info: @json(__('ui.workflow.showing_entries')),
                    infoEmpty: @json(__('ui.workflow.no_data')),
                    paginate: {previous: @json(__('ui.workflow.previous')), next: @json(__('ui.workflow.next'))}
                }
            });

        });
    </script>
@endpush
