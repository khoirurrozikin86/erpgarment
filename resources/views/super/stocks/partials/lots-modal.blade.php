    <div class="modal fade" id="itemLotsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="itemLotsTitle">{{ __('ui.workflow.lot_balances') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('ui.common.close') }}"></button></div>
            <div class="modal-body"><div class="table-responsive"><table class="table table-bordered table-sm"><thead><tr><th>{{ __('ui.workflow.lot_number') }}</th><th>{{ __('ui.common.supplier') }}</th><th>{{ __('ui.workflow.customs_document_number') }}</th><th>{{ __('ui.common.date') }}</th><th class="text-end">{{ __('ui.workflow.initial_quantity') }}</th><th class="text-end">{{ __('ui.workflow.current_quantity') }}</th></tr></thead><tbody id="itemLotsBody"></tbody></table></div></div>
        </div></div>
    </div>

@push('scripts')
    <script>
        $(function () {
            let lotsRequest;

            $(document).on('click', '.view-item-lots', function() {
                const button = $(this);
                const url = button.attr('data-lots-url');
                $('#itemLotsTitle').text(`{{ __('ui.workflow.lot_balances') }} — ${button.data('name')}`);
                $('#itemLotsBody').html(`<tr><td colspan="6" class="text-center">{{ __('ui.workflow.loading_lots') }}</td></tr>`);
                bootstrap.Modal.getOrCreateInstance(document.getElementById('itemLotsModal')).show();
                lotsRequest?.abort();
                lotsRequest = $.get(url).done(lots => {
                    const rows = lots.map(lot => `<tr><td>${$('<div>').text(lot.lot_number).html()}</td><td>${$('<div>').text(lot.supplier).html()}</td><td>${$('<div>').text(lot.customs_documents).html()}</td><td>${$('<div>').text(lot.received_at).html()}</td><td class="text-end">${lot.initial_quantity}</td><td class="text-end">${lot.current_quantity}</td></tr>`).join('');
                    $('#itemLotsBody').html(rows || `<tr><td colspan="6" class="text-center text-muted">{{ __('ui.workflow.no_open_lots') }}</td></tr>`);
                }).fail((_response, status) => {
                    if (status !== 'abort') {
                        $('#itemLotsBody').html(`<tr><td colspan="6" class="text-center text-danger">{{ __('ui.workflow.lots_load_failed') }}</td></tr>`);
                    }
                });
            });
        });
    </script>
@endpush
