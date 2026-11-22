@extends('layouts.admin')

@section('title', __('ui.workflow.count_page_title'))

@section('breadcrumb')
    <nav class="page-breadcrumb"><ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('super.stock-opnames.index') }}">{{ __('ui.common.stock_opname') }}</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ __('ui.workflow.count_page_heading') }}</li>
    </ol></nav>
@endsection

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h4 class="page-title mb-1">{{ __('ui.workflow.count_page_heading') }}</h4><span class="text-muted">{{ $stockOpname->number }} · {{ __('ui.workflow.system_balance_snapshot') }} {{ $stockOpname->counted_at?->format('d/m/Y H:i') }}</span></div>
        <a href="{{ route('super.stock-opnames.index') }}" class="btn btn-outline-secondary btn-sm"><i data-feather="arrow-left" class="icon-sm me-1"></i>{{ __('ui.common.back') }}</a>
    </div>

    @if(session('import_success'))
        <div class="alert alert-success" role="status">{{ session('import_success') }}</div>
    @endif
    <div class="alert alert-info">{{ __('ui.workflow.count_instructions') }}</div>

    <div class="card card-body mb-3">
        <h6 class="mb-2">{{ __('product_qr.scan') }}</h6>
        <form id="opname-qr-form">
            <label class="form-label" for="opname-qr-input">{{ __('product_qr.scan_input') }}</label>
            <div class="d-flex flex-wrap gap-2">
                <input type="text" class="form-control form-control-sm w-auto flex-grow-1" id="opname-qr-input" autocomplete="off" maxlength="2048" required>
                <button type="submit" class="btn btn-outline-primary btn-sm">{{ __('ui.common.search') }}</button>
                <button type="button" class="btn btn-primary btn-sm" id="opname-qr-camera">{{ __('product_qr.camera') }}</button>
            </div>
        </form>
        <p class="small text-danger mb-0 mt-2" id="opname-qr-status" role="status" hidden></p>
        <div id="opname-qr-reader" class="mt-3 mx-auto w-100" style="max-width: 360px" hidden></div>
    </div>

    <form id="stockOpnameCountForm">
        @csrf
        <div class="card mb-3"><div class="card-body">
            <div class="table-responsive"><table class="table table-bordered align-middle">
                <thead><tr><th>{{ __('variants.stock_parent_code') }} / {{ __('variants.stock_sku') }}</th><th>{{ __('ui.common.item') }}</th><th>{{ __('ui.workflow.color') }}</th><th>{{ __('ui.workflow.size') }}</th><th class="text-end">{{ __('ui.workflow.system_balance_at_count') }}</th><th style="width:220px">{{ __('ui.workflow.physical_count_result') }}</th><th class="text-end">{{ __('ui.common.difference') }}</th></tr></thead>
                <tbody>
                    @foreach ($stockOpname->items as $index => $item)
                        <tr class="opname-count-row" data-product-id="{{ $item->product?->id }}" data-product-code="{{ $item->product?->code }}" data-system="{{ $item->system_quantity }}">
                            <td>
                                <div class="fw-semibold">{{ $item->product?->parentProduct?->code ?? $item->product?->code ?? '—' }}</div>
                                @if ($item->product?->parentProduct)
                                    <div class="small text-muted">{{ $item->product->code }}</div>
                                @endif
                            </td>
                            <td>{{ $item->product?->name ?? __('ui.workflow.deleted_item') }}</td>
                            <td>{{ $item->product?->color ?? '—' }}</td>
                            <td>{{ $item->product?->size ?? '—' }}</td>
                            <td class="text-end">{{ \App\Support\DisplayNumber::format((float) $item->system_quantity, 4) }} {{ $item->product?->unit?->symbol ?: $item->product?->unit?->name }}</td>
                            <td>
                                <input type="hidden" name="items[{{ $index }}][product_id]" value="{{ $item->product_id }}">
                                <input type="number" name="items[{{ $index }}][counted_quantity]" class="form-control form-control-sm text-end counted-quantity" min="0" max="999999999999.9999" step="0.0001" value="{{ $item->counted_quantity }}" required>
                            </td>
                            <td class="text-end difference-cell">{{ $item->difference === null ? '—' : \App\Support\DisplayNumber::format((float) $item->difference, 4) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        </div></div>
        <div class="d-flex justify-content-end gap-2"><a href="{{ route('super.stock-opnames.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('ui.common.cancel') }}</a><button type="submit" id="saveCounts" class="btn btn-primary btn-sm"><i data-feather="save" class="icon-sm me-1"></i>{{ __('ui.workflow.save_count_result') }}</button></div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/html5-qrcode/html5-qrcode.min.js') }}"></script>
    <script>
        $(function() {
            const scanForm = document.getElementById('opname-qr-form');
            const input = document.getElementById('opname-qr-input');
            const status = document.getElementById('opname-qr-status');
            const camera = document.getElementById('opname-qr-camera');
            const reader = document.getElementById('opname-qr-reader');
            const detailUrl = new URL(@json(route('super.products.qr.show', ['product' => '__ITEM__'])), location.href);
            const detailPrefix = detailUrl.pathname.split('__ITEM__')[0];
            const rows = [...document.querySelectorAll('.opname-count-row[data-product-id]')];
            const byId = new Map(rows.filter(row => row.dataset.productId).map(row => [row.dataset.productId, row]));
            const byCode = new Map(rows.filter(row => row.dataset.productCode).map(row => [row.dataset.productCode, row]));
            let selectedRow;
            let scanner;
            let scanning = false;

            function showStatus(message = '') {
                status.textContent = message;
                status.hidden = !message;
            }

            function selectRow(value) {
                const code = value.trim();
                let row = byCode.get(code);
                if (!row && /^https?:\/\//i.test(code)) {
                    try {
                        const url = new URL(code);
                        const id = url.pathname.slice(detailPrefix.length);
                        if (url.origin === detailUrl.origin && url.pathname.startsWith(detailPrefix) && /^[0-9]+$/.test(id)) {
                            row = byId.get(id);
                        }
                    } catch {
                        // Invalid scan text is handled by the missing-item message.
                    }
                }
                if (!row) {
                    showStatus(@json(__('product_qr.scan_not_found')));
                    return;
                }

                showStatus();
                selectedRow?.classList.remove('table-primary');
                selectedRow = row;
                row.classList.add('table-primary');
                row.scrollIntoView({block: 'center'});
                const quantity = row.querySelector('.counted-quantity');
                quantity.focus({preventScroll: true});
                quantity.select();
                input.value = '';
            }

            async function stopScanner() {
                if (!scanning) return;
                scanning = false;
                camera.disabled = true;
                try {
                    await scanner.stop();
                } catch {
                    showStatus(@json(__('product_qr.camera_unavailable')));
                } finally {
                    reader.hidden = true;
                    camera.textContent = @json(__('product_qr.camera'));
                    camera.disabled = false;
                }
            }

            scanForm.addEventListener('submit', event => {
                event.preventDefault();
                selectRow(input.value);
            });
            camera.addEventListener('click', async () => {
                if (scanning) {
                    await stopScanner();
                    return;
                }

                showStatus();
                camera.disabled = true;
                reader.hidden = false;
                try {
                    scanner ??= new Html5Qrcode(reader.id);
                    await scanner.start({facingMode: 'environment'}, {fps: 10}, value => {
                        if (scanning) void stopScanner().then(() => selectRow(value));
                    }, () => {});
                    scanning = true;
                    camera.textContent = @json(__('product_qr.camera_close'));
                } catch {
                    reader.hidden = true;
                    showStatus(@json(__('product_qr.camera_unavailable')));
                } finally {
                    camera.disabled = false;
                }
            });

            const format = value => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 4 }).format(value);
            $('.counted-quantity').on('input', function() {
                const row = $(this).closest('.opname-count-row');
                const value = $(this).val();
                if (value === '') {
                    row.find('.difference-cell').text('—');
                    return;
                }
                const difference = Number(value) - Number(row.data('system'));
                row.find('.difference-cell').text(`${difference > 0 ? '+' : ''}${format(difference)}`);
            });

            $('#stockOpnameCountForm').on('submit', function(event) {
                event.preventDefault();
                const button = $('#saveCounts').prop('disabled', true);
                $.ajax({
                    url: @json(route('super.stock-opnames.count.save', $stockOpname)),
                    method: 'POST',
                    data: { ...Object.fromEntries(new FormData(this)), _method: 'PUT' },
                    success: response => Swal.fire({ icon: 'success', title: '{{ __('ui.workflow.saved') }}', text: response.message }).then(() => window.location.reload()),
                    error: xhr => {
                        const errors = xhr.responseJSON?.errors;
                        const message = errors ? Object.values(errors).flat().join('\n') : (xhr.responseJSON?.message || '{{ __('ui.workflow.count_save_failed') }}');
                        Swal.fire({ icon: 'error', title: '{{ __('ui.workflow.failure') }}', text: message });
                        button.prop('disabled', false);
                    }
                });
            });
        });
    </script>
@endpush
