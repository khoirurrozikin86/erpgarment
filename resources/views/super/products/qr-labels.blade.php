@extends('layouts.admin')

@section('title', __('product_qr.labels'))

@section('content')
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between gap-2">
        <h5 class="mb-0">{{ __('product_qr.labels') }}</h5>
        <a href="{{ route('super.products.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('ui.common.back') }}</a>
    </div>
    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif
        <form method="get" action="{{ route('super.products.qr.index') }}" class="row g-2 align-items-end mb-3">
            <div class="col-sm-4">
                <label class="form-label" for="qr-category">{{ __('ui.wip_issue.category') }}</label>
                <select class="form-select form-select-sm" name="category_id" id="qr-category">
                    <option value="">{{ __('product_qr.all_categories') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) ($filters['category_id'] ?? 0) === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-5">
                <label class="form-label" for="qr-search">{{ __('product_qr.search') }}</label>
                <input class="form-control form-control-sm" maxlength="150" type="search" name="q" id="qr-search" value="{{ $filters['q'] ?? '' }}">
            </div>
            <div class="col-auto"><button type="submit" class="btn btn-primary btn-sm">{{ __('ui.common.search') }}</button></div>
        </form>

        <form method="post" action="{{ route('super.products.qr.print') }}" id="qr-print-form">
            @csrf
            <input type="hidden" name="category_id" value="{{ $filters['category_id'] ?? '' }}">
            <input type="hidden" name="q" value="{{ $filters['q'] ?? '' }}">
            <p class="small text-muted mb-2">{{ __('product_qr.print_help') }}</p>
            <div class="d-flex flex-wrap align-items-end gap-2 mb-3">
                <div>
                    <label for="qr-copies" class="form-label">{{ __('product_qr.copies') }}</label>
                    <input class="form-control form-control-sm" type="number" name="copies" id="qr-copies" value="{{ old('copies', 1) }}" min="1" max="99" required>
                </div>
                <button class="btn btn-outline-primary btn-sm" type="submit" name="selection" value="checked" id="qr-print-checked" disabled>{{ __('product_qr.print_checked') }}</button>
                <button class="btn btn-primary btn-sm" type="submit" name="selection" value="filtered" @disabled($products->total() === 0)>{{ __('product_qr.print_filtered') }} ({{ $products->total() }})</button>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle">
                    <thead>
                        <tr>
                            <th><input type="checkbox" class="form-check-input" id="qr-check-page" aria-label="{{ __('product_qr.check_page') }}" @disabled($products->isEmpty())></th>
                            <th>{{ __('ui.wip_issue.category') }}</th>
                            <th>{{ __('variants.stock_parent_code') }}</th>
                            <th>{{ __('variants.stock_sku') }}</th>
                            <th>{{ __('ui.common.item_name') }}</th>
                            <th>{{ __('ui.workflow.color') }}</th>
                            <th>{{ __('ui.workflow.size') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($products as $product)
                            <tr>
                                <td><input type="checkbox" class="form-check-input qr-item-checkbox" name="product_ids[]" value="{{ $product->id }}" aria-label="{{ __('product_qr.choose_item', ['code' => $product->code]) }}"></td>
                                <td>{{ $product->category_name ?? '—' }}</td>
                                <td>{{ $product->parent_code ?? $product->code }}</td>
                                <td>{{ $product->parent_product_id ? $product->code : '—' }}</td>
                                <td>{{ $product->name }}</td>
                                <td>{{ $product->color ?: '—' }}</td>
                                <td>{{ $product->size ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">{{ __('ui.common.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>
        {{ $products->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const form = document.getElementById('qr-print-form');
        const page = document.getElementById('qr-check-page');
        const items = [...form.querySelectorAll('.qr-item-checkbox')];
        const printChecked = document.getElementById('qr-print-checked');
        function updateSelection() {
            const count = items.filter(item => item.checked).length;
            page.checked = count > 0 && count === items.length;
            page.indeterminate = count > 0 && count < items.length;
            printChecked.disabled = count === 0;
        }
        page.addEventListener('change', () => {
            items.forEach(item => { item.checked = page.checked; });
            updateSelection();
        });
        items.forEach(item => item.addEventListener('change', updateSelection));
        window.addEventListener('pageshow', updateSelection);
        updateSelection();
    })();
</script>
@endpush
