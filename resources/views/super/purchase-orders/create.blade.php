@extends('layouts.admin')

@section('title', __('ui.workflow.create_purchase_order'))

@section('breadcrumb')
    <nav class="page-breadcrumb"><ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="#">{{ __('ui.common.purchasing') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('super.purchase-orders.index') }}">{{ __('ui.common.purchase_order') }}</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ __('ui.common.create') }}</li>
    </ol></nav>
@endsection

@section('content')
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h5 class="mb-0">{{ __('ui.common.create_purchase_order') }}</h5>
            <a href="{{ route('super.purchase-orders.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('ui.common.back') }}</a>
        </div>
        <form id="purchaseOrderForm">
            @csrf
            <div class="card-body">
                <section aria-labelledby="po-document-title">
                    <h6 id="po-document-title" class="text-primary mb-3">{{ __('ui.workflow.order_details') }}</h6>
                    <div class="row g-3 g-xl-4">
                        <div class="col-lg-6">
                            <div class="row g-2 align-items-center mb-2">
                                <label for="po_purchase_request_number" class="col-md-4 col-form-label col-form-label-sm">{{ __('ui.common.purchase_request') }}<span class="text-danger">*</span></label>
                                <div class="col-md-8">
                                    <div class="input-group input-group-sm">
                                        <input type="hidden" id="po_purchase_request_id" name="purchase_request_id" value="{{ $initialPurchaseRequest?->id }}">
                                        <input type="text" class="form-control" id="po_purchase_request_number" placeholder="{{ __('ui.common.choose_purchase_request') }}" value="{{ $initialPurchaseRequest?->number }}" readonly required>
                                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#purchaseRequestPicker"><i data-feather="search" class="icon-sm me-1"></i>{{ __('ui.workflow.search_pr') }}</button>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-center mb-2">
                                <label for="po_supplier" class="col-md-4 col-form-label col-form-label-sm">{{ __('ui.common.supplier') }}</label>
                                <div class="col-md-8">
                                    <input type="text" class="form-control form-control-sm" id="po_supplier" value="" readonly placeholder="{{ __('ui.common.filled_from_request') }}">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="row g-2 align-items-center mb-2">
                                <label for="po_order_date" class="col-md-4 col-form-label col-form-label-sm">{{ __('ui.common.po_date') }}</label>
                                <div class="col-md-8">
                                    <input type="date" class="form-control form-control-sm" id="po_order_date" name="order_date" value="{{ now()->toDateString() }}" required>
                                </div>
                            </div>
                            <div class="row g-2 align-items-center mb-2">
                                <label for="po_expected_delivery" class="col-md-4 col-form-label col-form-label-sm">{{ __('ui.workflow.expected_delivery_date') }}</label>
                                <div class="col-md-8">
                                    <input type="date" class="form-control form-control-sm" id="po_expected_delivery" name="expected_delivery_at">
                                </div>
                            </div>
                            <div class="row g-2 align-items-center mb-2">
                                <label for="po_payment_terms" class="col-md-4 col-form-label col-form-label-sm">{{ __('ui.common.payment_terms') }}</label>
                                <div class="col-md-8">
                                    <input type="text" class="form-control form-control-sm" id="po_payment_terms" name="payment_terms" maxlength="2000" placeholder="{{ __('ui.workflow.payment_example') }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="border-top mt-3 pt-3" aria-labelledby="po-items-title">
                    <h6 id="po-items-title" class="text-primary mb-2">{{ __('ui.raw_material_order.item_details') }}</h6>
                        <div class="alert alert-info py-2">{{ __('ui.workflow.po_source_guidance') }}</div>
                        <div id="po-production-summary" class="alert alert-light border py-2 d-none"></div>
                        <div class="table-responsive mb-3">
                            <table class="table table-sm table-bordered align-middle">
                                <thead><tr><th>{{ __('ui.common.item') }}</th><th>{{ __('ui.workflow.color') }}</th><th>{{ __('ui.workflow.size') }}</th><th class="text-end">{{ __('ui.common.quantity') }}</th><th class="text-end">{{ __('ui.common.unit_price') }}</th><th class="text-end">{{ __('ui.common.subtotal') }}</th></tr></thead>
                                <tbody id="purchase-order-items"><tr><td colspan="6" class="text-center text-muted py-2">{{ __('ui.workflow.load_pr_items_prompt') }}</td></tr></tbody>
                                <tfoot><tr><th colspan="5" class="text-end">{{ __('ui.common.order_total') }}</th><th class="text-end" id="purchase-order-total">Rp 0</th></tr></tfoot>
                            </table>
                        </div>
                    <div class="row g-2 align-items-start mt-2">
                        <label for="po_notes" class="col-md-2 col-form-label col-form-label-sm">{{ __('ui.common.notes') }}</label>
                        <div class="col-md-10">
                            <textarea class="form-control form-control-sm" id="po_notes" name="notes" rows="2" maxlength="5000" placeholder="{{ __('ui.common.notes_for_supplier') }}"></textarea>
                        </div>
                    </div>
                </section>
            </div>
            <div class="card-footer d-flex flex-wrap justify-content-end gap-2">
                <a href="{{ route('super.purchase-orders.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('ui.common.cancel') }}</a>
                <button type="submit" class="btn btn-primary btn-sm" id="submitPurchaseOrder" disabled><i data-feather="save" class="icon-sm me-1"></i>{{ __('ui.workflow.save_as_draft') }}</button>
            </div>
        </form>
    </div>

    <div class="modal fade" id="purchaseRequestPicker" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header">
                <div><h5 class="modal-title">{{ __('ui.common.choose_purchase_request') }}</h5><small class="text-muted">{{ __('ui.workflow.approved_pr_without_po') }}</small></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('ui.common.close') }}"></button>
            </div>
            <div class="modal-body"><div class="table-responsive">
                <table id="eligible-purchase-requests" class="table table-bordered table-hover align-middle w-100">
                    <thead><tr><th>{{ __('ui.common.pr_number') }}</th><th>{{ __('ui.common.supplier') }}</th><th>{{ __('ui.common.requester') }}</th><th>{{ __('ui.common.row_count') }}</th><th>{{ __('ui.common.total') }}</th><th width="90">{{ __('ui.common.action') }}</th></tr></thead>
                </table>
            </div></div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">{{ __('ui.common.close') }}</button></div>
        </div></div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            const pickerElement = document.getElementById('purchaseRequestPicker');
            const pickerModal = bootstrap.Modal.getOrCreateInstance(pickerElement);
            const money = value => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(Number(value || 0));
            const table = $('#eligible-purchase-requests').DataTable({
                language: @include('admin.partials.datatable-language'),
                processing: true, serverSide: true, responsive: true,
                ajax: @json(route('super.purchase-orders.eligible')),
                columns: [
                    { data: 'number', name: 'number' },
                    { data: 'supplier_name', name: 'supplier_name', orderable: false, searchable: false },
                    { data: 'requester_name', name: 'requester_name', orderable: false, searchable: false },
                    { data: 'items_count', searchable: false, className: 'text-center' },
                    { data: 'total_amount', name: 'total_amount', searchable: false, className: 'text-end', render: data => money(data) },
                    { data: 'actions', orderable: false, searchable: false, className: 'text-center' }
                ],
                order: [[0, 'desc']],
                drawCallback: function() { if (window.feather) feather.replace(); }
            });

            function loadPurchaseRequest(id, number) {
                $('#po_purchase_request_id').val(id);
                $('#po_purchase_request_number').val(number);
                $('#submitPurchaseOrder').prop('disabled', true);
                $('#purchase-order-items').html('<tr><td colspan="6" class="text-center text-muted">{{ __('ui.workflow.loading_pr_details') }}</td></tr>');
                const sourceUrl = @json(route('super.purchase-orders.source', ['purchaseRequestId' => '__ID__']));
                $.get(sourceUrl.replace('__ID__', encodeURIComponent(id)))
                    .done(function(source) {
                        $('#po_supplier').val(source.supplier);
                        const productionRows = (source.production_details || []).map(detail => {
                            const quantity = detail.quantity === null ? '—' : Number(detail.quantity).toLocaleString('id-ID', { maximumFractionDigits: 4 });
                            return `<span class="text-nowrap me-3"><strong>${$('<div>').text(detail.style || '—').html()}</strong> / ${$('<div>').text(detail.color || '—').html()} / ${$('<div>').text(detail.size || '—').html()} / ${quantity}</span>`;
                        }).join('');
                        $('#po-production-summary').toggleClass('d-none', !productionRows).html(productionRows);
                        const body = $('#purchase-order-items').empty();
                        source.items.forEach(item => {
                            body.append($('<tr>').append(
                                $('<td>').text(`${item.code} — ${item.name}`),
                                $('<td>').text(item.color || '—'),
                                $('<td>').text(item.size || '—'),
                                $('<td class="text-end">').text(`${item.quantity} ${item.unit}`),
                                $('<td class="text-end">').text(money(item.unit_price)),
                                $('<td class="text-end">').text(money(item.line_total))
                            ));
                        });
                        $('#purchase-order-total').text(money(source.items.reduce((sum, item) => sum + Number(item.line_total || 0), 0)));
                        $('#submitPurchaseOrder').prop('disabled', !source.items.length);
                    })
                    .fail(xhr => {
                        $('#po_supplier').val('');
                        $('#purchase-order-items').html('<tr><td colspan="6" class="text-center text-danger">{{ __('ui.workflow.pr_unavailable') }}</td></tr>');
                        Swal.fire({ icon: 'error', title: '{{ __('ui.workflow.failure') }}', text: xhr.responseJSON?.message || '{{ __('ui.workflow.pr_cannot_make_po') }}' });
                    });
            }

            $(document).on('click', '.btn-select-purchase-request', function() {
                loadPurchaseRequest($(this).data('id'), $(this).data('number'));
                pickerModal.hide();
            });

            $('#purchaseOrderForm').on('submit', function(e) {
                e.preventDefault();
                if (!$('#po_purchase_request_id').val()) return;
                const button = $('#submitPurchaseOrder');
                button.prop('disabled', true).text('{{ __('ui.workflow.saving') }}');
                $.ajax({
                    url: @json(route('super.purchase-orders.store')),
                    method: 'POST',
                    data: $(this).serialize(),
                    success: response => Swal.fire({ icon: 'success', title: '{{ __('ui.workflow.success') }}', text: response.message }).then(() => {
                        window.location.href = @json(route('super.purchase-orders.index'));
                    }),
                    error: function(xhr) {
                        const errors = xhr.responseJSON?.errors;
                        const message = errors ? Object.values(errors).flat().join('\n') : (xhr.responseJSON?.message || '{{ __('ui.workflow.po_save_failed') }}');
                        Swal.fire({ icon: 'error', title: '{{ __('ui.workflow.failure') }}', text: message });
                    },
                    complete: function() {
                        button.prop('disabled', !$('#po_purchase_request_id').val())
                            .html('<i data-feather="save" class="icon-sm me-1"></i> ' + @json(__('ui.workflow.save_as_draft')));
                        if (window.feather) feather.replace();
                    }
                });
            });

            @if ($initialPurchaseRequest)
                loadPurchaseRequest(@json($initialPurchaseRequest->id), @json($initialPurchaseRequest->number));
            @endif
            pickerElement.addEventListener('shown.bs.modal', () => table.columns.adjust().responsive.recalc());
        });
    </script>
@endpush
