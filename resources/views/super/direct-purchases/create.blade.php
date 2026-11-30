@extends('layouts.admin')
@section('title', __('ui.direct_purchase.create'))

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center gap-2">
            <h5 class="mb-0">{{ __('ui.direct_purchase.create') }}</h5>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('super.direct-purchases.index') }}">{{ __('ui.common.back') }}</a>
        </div>
        <div class="card-body">
            <p class="text-muted">{{ __('ui.direct_purchase.instructions') }}</p>
            @if ($errors->any())
                <ul class="alert alert-danger ps-4" role="alert">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
            <form method="POST" action="{{ route('super.direct-purchases.store') }}">
                @csrf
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
                        <label for="received_at" class="form-label">{{ __('ui.common.received_date') }}</label>
                        <input type="date" name="received_at" id="received_at" class="form-control"
                            max="{{ today()->toDateString() }}" value="{{ old('received_at', today()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label for="invoice_number" class="form-label">{{ __('ui.common.invoice_number') }}</label>
                        <input name="invoice_number" id="invoice_number" class="form-control" maxlength="100" value="{{ old('invoice_number') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label for="invoice_date" class="form-label">{{ __('ui.common.invoice_date') }}</label>
                        <input type="date" name="invoice_date" id="invoice_date" class="form-control" max="{{ today()->toDateString() }}"
                            value="{{ old('invoice_date', today()->toDateString()) }}" required>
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
                            <th>{{ __('ui.direct_purchase.lot') }}</th>
                            <th></th>
                        </tr></thead>
                        <tbody id="direct-purchase-items">
                            @foreach (collect(old('items', [[]]))->take(100)->values() as $index => $item)
                                @include('super.direct-purchases.item', ['item' => (array) $item])
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-between gap-2">
                    <button type="button" class="btn btn-outline-primary btn-sm" id="direct-purchase-add">{{ __('ui.general_purchase.add_item') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('ui.common.save') }}</button>
                </div>
            </form>
        </div>
    </div>
    <template id="direct-purchase-template">
        @include('super.direct-purchases.item', ['item' => [], 'index' => 0])
    </template>
    <script>
        (() => {
            const rows = document.getElementById('direct-purchase-items');
            const template = document.getElementById('direct-purchase-template');
            const add = document.getElementById('direct-purchase-add');
            const update = () => {
                Array.from(rows.rows).forEach((row, index) => {
                    row.querySelectorAll('[data-field]').forEach(field => {
                        field.name = 'items[' + index + '][' + field.dataset.field + ']';
                    });
                    row.querySelector('[data-remove]').disabled = rows.rows.length < 2;
                    const product = row.querySelector('[data-field="product_id"]');
                    row.querySelector('[data-field="lot_number"]').required = product.selectedOptions[0]?.dataset.trackStock === '1';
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
            rows.addEventListener('change', update);
            if (!rows.rows.length) append();
            update();
        })();
    </script>
@endsection
