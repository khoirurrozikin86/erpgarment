@extends('layouts.admin')
@section('title', __('ui.general_purchase.create'))

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center gap-2">
            <h5 class="mb-0">{{ __('ui.general_purchase.create') }}</h5>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('super.general-purchase-orders.index') }}">{{ __('ui.common.back') }}</a>
        </div>
        <div class="card-body">
            @include('super.general-purchase-orders.feedback')
            <form method="POST" action="{{ route('super.general-purchase-orders.store') }}">
                @csrf
                <input type="hidden" name="request_id" value="{{ old('request_id', $requestId) }}">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="supplier_id" class="form-label">{{ __('ui.common.supplier') }}</label>
                        <select id="supplier_id" name="supplier_id" class="form-select" required>
                            <option value="">{{ __('ui.modules.select') }}</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->code }} — {{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="expected_delivery_at" class="form-label">{{ __('ui.general_purchase.delivery_date') }}</label>
                        <input type="date" name="expected_delivery_at" id="expected_delivery_at" class="form-control"
                            min="{{ today()->toDateString() }}" value="{{ old('expected_delivery_at') }}">
                    </div>
                    <div class="col-md-6">
                        <label for="payment_terms" class="form-label">{{ __('ui.general_purchase.payment_terms') }}</label>
                        <input name="payment_terms" id="payment_terms" class="form-control" maxlength="255" value="{{ old('payment_terms') }}">
                    </div>
                    <div class="col-md-6">
                        <label for="notes" class="form-label">{{ __('ui.common.notes') }}</label>
                        <textarea name="notes" id="notes" class="form-control" maxlength="2000" rows="2">{{ old('notes') }}</textarea>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-2">
                        <thead><tr>
                            <th>{{ __('ui.common.item_name') }}</th>
                            <th>{{ __('ui.common.quantity') }}</th>
                            <th>{{ __('ui.common.unit_price') }} (Rp)</th>
                            <th></th>
                        </tr></thead>
                        <tbody id="general-po-items">
                            @foreach (collect(old('items', [[]]))->take(100)->values() as $index => $item)
                                @include('super.general-purchase-orders.item', ['item' => (array) $item])
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-between gap-2">
                    <button type="button" class="btn btn-outline-primary btn-sm" id="general-po-add">{{ __('ui.general_purchase.add_item') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('ui.common.save_draft') }}</button>
                </div>
            </form>
        </div>
    </div>
    <template id="general-po-template">
        @include('super.general-purchase-orders.item', ['item' => [], 'index' => 0])
    </template>
    <script>
        (() => {
            const rows = document.getElementById('general-po-items');
            const template = document.getElementById('general-po-template');
            const add = document.getElementById('general-po-add');
            const update = () => {
                Array.from(rows.rows).forEach((row, index) => {
                    row.querySelectorAll('[data-field]').forEach(field => {
                        field.name = 'items[' + index + '][' + field.dataset.field + ']';
                    });
                    row.querySelector('[data-remove]').disabled = rows.rows.length < 2;
                });
                add.disabled = rows.rows.length >= 100;
            };
            const append = () => rows.append(template.content.cloneNode(true));
            add.addEventListener('click', () => {
                append();
                update();
                rows.lastElementChild.querySelector('select').focus();
            });
            rows.addEventListener('click', event => {
                const remove = event.target.closest('[data-remove]');
                if (remove && rows.rows.length > 1) {
                    remove.closest('tr').remove();
                    update();
                }
            });
            if (!rows.rows.length) append();
            update();
        })();
    </script>
@endsection
