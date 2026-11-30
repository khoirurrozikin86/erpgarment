@extends('layouts.admin')
@section('title', __('stock_scan.title'))

@section('content')
    <h4 class="page-title mb-3">{{ __('stock_scan.title') }}</h4>

    <div class="card mb-3">
        <div class="card-body">
            <form id="stock-scan-form" action="{{ route('super.stocks.scan') }}" method="GET">
                <label class="form-label" for="stock-scan-code">{{ __('stock_scan.code') }}</label>
                <div class="d-flex gap-2 flex-wrap">
                    <input id="stock-scan-code" name="code" type="text" class="form-control w-auto"
                        maxlength="255" autocomplete="off" spellcheck="false" autofocus required
                        aria-describedby="stock-scan-help">
                    <button type="submit" class="btn btn-primary">{{ __('ui.common.search') }}</button>
                    <button id="stock-scan-camera" type="button" class="btn btn-outline-primary">{{ __('product_qr.camera') }}</button>
                </div>
                <p class="form-text mb-0" id="stock-scan-help">{{ __('stock_scan.instructions') }}</p>
                @error('code')
                    <p class="text-danger mb-0" role="alert">{{ $message }}</p>
                @enderror
            </form>
            <div id="stock-scan-reader" class="mt-3" style="max-width: 480px" hidden></div>
            <p id="stock-scan-message" class="text-danger mt-2 mb-0" role="alert" hidden></p>
        </div>
    </div>

    @if ($code !== '')
        @if ($rows->isEmpty())
            <p class="alert alert-warning" role="status">{{ __('stock_scan.not_found', ['code' => $code]) }}</p>
        @else
            @php($statuses = ['safe_stock' => 'bg-success', 'low_stock' => 'bg-warning text-dark', 'out_of_stock' => 'bg-danger'])
            <div class="card">
                <div class="card-body table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0">
                        <caption class="caption-top pt-0">{{ __('stock_scan.code') }} · {{ $code }}</caption>
                        <thead>
                            <tr>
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
                                <th>{{ __('stock_scan.lots') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="text-nowrap">{{ $row['parent_code'] }}</td>
                                    <td class="text-nowrap">
                                        @can('stock-card.view')
                                            <a href="{{ route('super.stock-card.index', ['product_id' => $row['id']]) }}">{{ $row['code'] }}</a>
                                        @else
                                            {{ $row['code'] }}
                                        @endcan
                                    </td>
                                    <td>{{ $row['name'] }}</td>
                                    <td>{{ $row['color'] }}</td>
                                    <td>{{ $row['size'] }}</td>
                                    <td>{{ $row['category'] ?? '—' }}</td>
                                    <td>{{ $row['unit'] ?? '—' }}</td>
                                    <td class="text-end fw-semibold">{{ \App\Support\DisplayNumber::format($row['quantity'], 4) }}</td>
                                    <td class="text-end">{{ \App\Support\DisplayNumber::format($row['threshold'], 4) }}</td>
                                    <td><span class="badge {{ $statuses[$row['status']] }}">{{ __('ui.modules.'.$row['status']) }}</span></td>
                                    <td>
                                        <button type="button" class="btn btn-outline-primary btn-sm text-nowrap view-item-lots"
                                            data-lots-url="{{ route('super.stocks.lots', ['product' => $row['id']]) }}"
                                            data-name="{{ $row['name'] }}">{{ __('ui.workflow.view_lots') }}</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @include('super.stocks.partials.lots-modal')
        @endif
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/html5-qrcode/html5-qrcode.min.js') }}"></script>
    <script>
        $(function () {
            const form = document.getElementById('stock-scan-form');
            const input = document.getElementById('stock-scan-code');
            const camera = document.getElementById('stock-scan-camera');
            const reader = document.getElementById('stock-scan-reader');
            const message = document.getElementById('stock-scan-message');
            let scanner;
            let scanning = false;
            let submitting = false;

            window.addEventListener('pageshow', event => {
                if (event.persisted) {
                    submitting = false;
                    input.value = '';
                    input.focus();
                }
            });

            form.addEventListener('submit', event => {
                if (submitting || !input.value.trim()) {
                    event.preventDefault();
                    return;
                }

                submitting = true;
                if (scanning) void scanner.stop().catch(() => {});
            });

            camera.addEventListener('click', async () => {
                camera.disabled = true;
                message.hidden = true;

                try {
                    if (scanning) {
                        await scanner.stop();
                        reader.hidden = true;
                        scanning = false;
                        camera.textContent = @js(__('product_qr.camera'));
                        input.focus();
                        return;
                    }

                    reader.hidden = false;
                    scanner ??= new Html5Qrcode(reader.id);
                    await scanner.start({facingMode: 'environment'}, {fps: 10}, value => {
                        if (!submitting && value.trim()) {
                            input.value = value.trim();
                            form.requestSubmit();
                        }
                    });
                    scanning = true;
                    camera.textContent = @js(__('product_qr.camera_close'));
                } catch {
                    if (!scanning) reader.hidden = true;
                    message.textContent = @js(__('product_qr.camera_unavailable'));
                    message.hidden = false;
                } finally {
                    camera.disabled = false;
                }
            });
        });
    </script>
@endpush
