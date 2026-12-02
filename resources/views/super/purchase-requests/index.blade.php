@extends('layouts.admin')

@section('title', __('ui.common.purchase_request'))

@section('breadcrumb')
    <nav class="page-breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="#">{{ __('ui.common.purchasing') }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('ui.common.purchase_request') }}</li>
        </ol>
    </nav>
@endsection

@section('content')
    <div class="row">
        <div class="mobile-list-header d-flex justify-content-between align-items-center mb-3">
            <div>
                <h4 class="page-title mb-1">{{ __('ui.common.purchase_request') }}</h4>
                <span class="text-muted">{{ __('ui.workflow.pr_subtitle') }}</span>
            </div>
            <div class="mobile-list-actions d-flex flex-wrap gap-2">
                @can('purchase-requests.view')
                    <a href="{{ route('super.purchase-requests.export') }}" id="exportPurchaseRequests" class="btn btn-outline-success btn-sm">
                        <i data-feather="download" class="icon-sm me-1"></i>
                        <span class="mobile-list-action-label">{{ __('ui.common.export_excel') }}</span></a>
                @endcan
                @can('purchase-requests.create')
                    <a href="{{ route('super.purchase-requests.create') }}" class="btn btn-primary btn-sm">
                        <i data-feather="plus" class="icon-sm me-1"></i>
                        <span class="mobile-list-action-label">{{ __('ui.workflow.create_purchase_request') }}</span></a>
                @endcan
            </div>
        </div>

        <div class="col-12">
            @include('super.purchasing.date-filter', ['compactActions' => true])
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="purchase-requests-table" class="mobile-list-table table table-bordered table-hover align-middle w-100">
                            <thead><tr>
                                <th width="50">{{ __('ui.common.no') }}</th><th>{{ __('ui.common.pr_number') }}</th><th>{{ __('ui.common.request_date') }}</th><th>{{ __('ui.common.mr_number') }}</th><th>{{ __('ui.workflow.buyer_po_no') }}</th><th>{{ __('ui.nav.styles') }} / {{ __('ui.workflow.color') }} / {{ __('ui.workflow.size') }} / {{ __('ui.workflow.order_quantity') }}</th><th>{{ __('ui.workflow.items_needed') }}</th><th>{{ __('ui.common.supplier') }}</th>
                                <th>{{ __('ui.common.requester') }}</th><th>{{ __('ui.common.estimated_total') }}</th><th>{{ __('ui.common.status') }}</th><th width="130" class="text-end">{{ __('ui.common.action') }}</th>
                            </tr></thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="viewPurchaseRequestModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewPurchaseRequestTitle">{{ __('ui.workflow.pr_detail') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('ui.common.close') }}"></button>
            </div>
            <div class="modal-body" id="viewPurchaseRequestBody"></div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">{{ __('ui.common.close') }}</button></div>
        </div></div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            const viewModal = new bootstrap.Modal(document.getElementById('viewPurchaseRequestModal'));
            const money = value => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(Number(value || 0));
            const safe = value => $('<div>').text(value ?? '').html();
            const table = $('#purchase-requests-table').DataTable({
                language: @include('admin.partials.datatable-language'),
                processing: true,
                serverSide: true,
                responsive: true,
                ajax: {
                    url: @json(route('super.purchase-requests.dt')),
                    data: data => { data.from_date = $('#from_date').val(); data.to_date = $('#to_date').val(); }
                },
                columns: [
                    { data: 'id', orderable: false, searchable: false, render: (data, type, row, meta) => meta.row + meta.settings._iDisplayStart + 1 },
                    { data: 'number', name: 'number' },
                    { data: 'effective_document_date', name: 'effective_document_date', searchable: false, render: data => data ? new Date(data + 'T00:00:00').toLocaleDateString('id-ID') : '—' },
                    { data: 'material_request_number', name: 'material_request.number', orderable: false, searchable: false },
                    { data: 'buyer_po_number', orderable: false, searchable: false, defaultContent: '—' },
                    { data: 'production_item', orderable: false, searchable: false, defaultContent: '—' },
                    { data: 'required_items', orderable: false, searchable: false, defaultContent: '—' },
                    { data: 'supplier_name', name: 'supplier.name', orderable: false, searchable: false },
                    { data: 'requester_name', name: 'requester_name', orderable: false, searchable: false },
                    { data: 'total_amount', name: 'total_amount', searchable: false, className: 'text-end', render: data => money(data) },
                    { data: 'status_label', name: 'status', searchable: false },
                    { data: 'actions', orderable: false, searchable: false, className: 'text-end mobile-list-row-actions' }
                ],
                order: [[1, 'desc']],
                drawCallback: function() { if (window.feather) feather.replace(); }
            });

            $('#applyDateFilter').on('click', () => table.ajax.reload());
            $('#todayDateFilter').on('click', () => {
                const today = @json(now()->toDateString());
                $('#from_date, #to_date').val(today);
                table.ajax.reload();
            });

            $('#exportPurchaseRequests').on('click', function() {
                const url = new URL(this.href, window.location.origin);
                const fromDate = $('#from_date').val();
                const toDate = $('#to_date').val();
                if (fromDate) url.searchParams.set('from_date', fromDate);
                else url.searchParams.delete('from_date');
                if (toDate) url.searchParams.set('to_date', toDate);
                else url.searchParams.delete('to_date');
                this.href = url.toString();
            });

            $(document).on('click', '.btn-view-purchase-request', function() {
                $.get($(this).data('url')).done(function(request) {
                    const status = { pending: '{{ __('ui.workflow.approval_pending') }}', approved: '{{ __('ui.workflow.approval_approved') }}', rejected: '{{ __('ui.workflow.approval_rejected') }}' }[request.status];
                    const productionRows = (request.production_details || []).map(detail => {
                        const quantity = detail.quantity === null ? '—' : Number(detail.quantity).toLocaleString('id-ID', { maximumFractionDigits: 4 });
                        return `<tr><td>${safe(detail.style || '—')}</td><td>${safe(detail.color || '—')}</td><td>${safe(detail.size || '—')}</td><td class="text-end">${quantity}</td></tr>`;
                    }).join('');
                    const rows = request.items.map(item => `<tr><td>${safe(item.code)} — ${safe(item.product)}</td><td>${safe(item.color || '—')}</td><td>${safe(item.size || '—')}</td><td class="text-end">${item.quantity} ${safe(item.unit)}</td><td class="text-end">${money(item.unit_price)}</td><td class="text-end">${money(item.line_total)}</td></tr>`).join('');
                    $('#viewPurchaseRequestTitle').text(`Purchase Request ${request.number}`);
                    $('#viewPurchaseRequestBody').html(`
                        <dl class="row mb-3"><dt class="col-sm-3">{{ __('ui.common.material_request') }}</dt><dd class="col-sm-9">${safe(request.material_request_number)}</dd>
                        <dt class="col-sm-3">{{ __('ui.common.supplier') }}</dt><dd class="col-sm-9">${safe(request.supplier)}</dd>
                        <dt class="col-sm-3">{{ __('ui.common.requester') }}</dt><dd class="col-sm-9">${safe(request.requester)}</dd>
                        <dt class="col-sm-3">{{ __('ui.common.status') }}</dt><dd class="col-sm-9">${status}</dd>
                        <dt class="col-sm-3">{{ __('ui.common.notes') }}</dt><dd class="col-sm-9 text-break">${safe(request.notes)}</dd>
                        <dt class="col-sm-3">{{ __('ui.common.reviewed_by') }}</dt><dd class="col-sm-9">${safe(request.reviewer)} (${safe(request.reviewed_at)})</dd>
                        <dt class="col-sm-3">{{ __('ui.common.approval_notes') }}</dt><dd class="col-sm-9 text-break">${safe(request.review_note)}</dd></dl>
                        ${productionRows ? `<div class="table-responsive mb-3"><table class="table table-sm table-bordered"><thead><tr><th>{{ __('ui.nav.styles') }}</th><th>{{ __('ui.workflow.color') }}</th><th>{{ __('ui.workflow.size') }}</th><th class="text-end">{{ __('ui.workflow.order_quantity') }}</th></tr></thead><tbody>${productionRows}</tbody></table></div>` : ''}
                        <div class="table-responsive"><table class="table table-sm table-bordered"><thead><tr><th>{{ __('ui.common.item') }}</th><th>{{ __('ui.workflow.color') }}</th><th>{{ __('ui.workflow.size') }}</th><th class="text-end">{{ __('ui.common.quantity') }}</th><th class="text-end">{{ __('ui.common.unit_price') }}</th><th class="text-end">{{ __('ui.common.subtotal') }}</th></tr></thead><tbody>${rows}</tbody><tfoot><tr><th colspan="5" class="text-end">{{ __('ui.common.estimated_total') }}</th><th class="text-end">${money(request.total_amount)}</th></tr></tfoot></table></div>`);
                    viewModal.show();
                }).fail(() => Swal.fire({ icon: 'error', title: '{{ __('ui.workflow.failure') }}', text: '{{ __('ui.workflow.pr_detail_load_failed') }}' }));
            });

            $(document).on('click', '.btn-review-purchase-request', function() {
                const button = $(this);
                const rejecting = button.data('status') === 'rejected';
                Swal.fire({
                    icon: rejecting ? 'warning' : 'question',
                    title: rejecting ? '{{ __('ui.workflow.reject_pr_prompt') }}' : '{{ __('ui.workflow.approve_pr_prompt') }}',
                    input: 'textarea',
                    inputLabel: rejecting ? '{{ __('ui.workflow.rejection_reason_required') }}' : '{{ __('ui.workflow.approval_note') }}',
                    inputPlaceholder: '{{ __('ui.workflow.note_for_requester') }}',
                    showCancelButton: true,
                    confirmButtonText: rejecting ? '{{ __('ui.workflow.reject') }}' : '{{ __('ui.workflow.approve') }}',
                    cancelButtonText: '{{ __('ui.common.cancel') }}',
                    inputValidator: value => rejecting && !value?.trim() ? '{{ __('ui.workflow.rejection_reason_missing') }}' : undefined
                }).then(result => {
                    if (!result.isConfirmed) return;
                    $.ajax({
                        url: button.data('url'), method: 'POST',
                        data: { _token: @json(csrf_token()), _method: 'PUT', note: result.value || '' },
                        success: response => { Swal.fire({ icon: 'success', title: '{{ __('ui.workflow.success') }}', text: response.message }); table.ajax.reload(null, false); },
                        error: xhr => Swal.fire({ icon: 'error', title: '{{ __('ui.workflow.failure') }}', text: xhr.responseJSON?.message || '{{ __('ui.workflow.pr_status_update_failed') }}' })
                    });
                });
            });
        });
    </script>
@endpush
