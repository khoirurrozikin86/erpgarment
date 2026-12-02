@extends('layouts.admin')
@include('super.boms.partials.feedback')
@section('title', __('ui.workflow.bom_title'))
@section('breadcrumb')
<nav class="page-breadcrumb"><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="{{ route('super.boms.index') }}">{{ __('ui.workflow.bom_title') }}</a></li><li class="breadcrumb-item active">{{ __('ppic.material_details') }}</li></ol></nav>
@endsection
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h4 class="page-title mb-1">{{ __('ppic.bom_details') }}</h4><p class="text-muted mb-0">{{ $product->style_code }} · {{ $product->code }} — {{ $product->name }}</p></div>
    <div class="d-flex gap-2">
        @if($bills->isNotEmpty())@can('boms.update')<a href="{{ route('super.boms.edit', $bills->first()) }}" class="btn btn-sm btn-outline-primary">{{ __('ui.workflow.bom_edit') }}</a>@endcan @endif
        <a href="{{ route('super.boms.index') }}" class="btn btn-sm btn-light border">{{ __('ui.common.back') }}</a>
    </div>
</div>
@forelse($bills as $bom)
<div class="card border-0 shadow-sm bom-card mb-3">
    <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3"><div><h6 class="mb-0">{{ $bom->number }} · {{ $product->style_code }} · {{ $product->code }}</h6><small class="text-muted">{{ $product->name }} · {{ __('variants.bom_type_'.$bom->bom_type) }}</small></div><span class="badge rounded-pill text-bg-light">{{ __('ppic.material_count', ['count' => $bom->items->count()]) }}</span></div>
    <div class="card-body"><div class="table-responsive">
        <table class="table table-hover align-middle w-100 bom-detail-table mb-0">
            <thead class="table-light"><tr><th>{{ __('ui.common.no') }}</th><th>{{ __('ui.common.action') }}</th><th>{{ __('variants.stock_parent_code') }}</th><th>{{ __('variants.stock_sku') }}</th><th>{{ __('ui.common.item_name') }}</th><th>{{ __('ui.common.unit') }}</th><th>{{ __('variants.applies_color') }}</th><th>{{ __('variants.applies_size') }}</th><th>{{ __('ppic.consumption_per_piece') }}</th><th>{{ __('ppic.span') }}</th><th>{{ __('ppic.scrap_percent') }}</th><th>{{ __('ui.common.recorded_by') }}</th></tr></thead>
            <tbody>
            @foreach($bom->items as $item)
                <tr><td></td><td class="text-nowrap">
                    @can('boms.update')<a class="btn btn-sm btn-outline-primary bom-action" href="{{ route('super.boms.edit', $bom) }}" title="{{ __('ui.common.edit') }}">{{ __('ui.common.edit') }}</a>@endcan
                    @can('boms.delete')<form method="POST" action="{{ route('super.boms.items.destroy', [$bom, $item]) }}" class="d-inline bom-delete-form" data-confirm="{{ __('variants.bom_item_delete_confirm') }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger bom-action" type="submit">{{ __('ui.common.delete') }}</button></form>@endcan
                </td><td>{{ $item->product?->parentProduct?->code ?? $item->product?->code ?? '—' }}</td><td>{{ $item->product?->parent_product_id ? $item->product->code : '—' }}</td><td>{{ $item->product?->variant_display_name }}</td><td>{{ $item->product?->unit?->symbol ?: $item->product?->unit?->name ?: '—' }}</td><td>{{ $item->applies_to_color ?: __('variants.all') }}</td><td>{{ $item->applies_to_size ?: __('variants.all') }}</td><td>{{ \App\Support\DisplayNumber::format((float) $item->quantity, 4) }}</td><td>{{ \App\Support\DisplayNumber::format((float) $item->span, 4) }}</td><td>{{ \App\Support\DisplayNumber::format((float) $item->wastage_percent, 3) }}</td><td>{{ $bom->creator?->name ?: '—' }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div></div>
</div>
@empty<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">{{ __('ppic.no_bom_for_item') }}</div></div>@endforelse
@endsection
@push('styles')
<style>
    .bom-card { border-radius: .75rem; }
    .bom-card .table thead th { color: #64748b; font-size: .75rem; font-weight: 600; letter-spacing: .025em; text-transform: uppercase; border-bottom-color: #e9eef5; white-space: nowrap; }
    .bom-card .table tbody td { border-color: #eef2f6; }
    .bom-action { --bs-btn-padding-y: .2rem; --bs-btn-padding-x: .5rem; --bs-btn-font-size: .75rem; --bs-btn-border-radius: .4rem; margin: .08rem; }
    .dataTables_wrapper .dataTables_length label, .dataTables_wrapper .dataTables_filter label { display: inline-flex; align-items: center; gap: .45rem; margin-bottom: 0; white-space: nowrap; }
    .dataTables_wrapper .dataTables_length select { width: auto !important; min-width: 4.25rem; height: 2rem; box-sizing: border-box; margin: 0 !important; padding: .2rem 1.75rem .2rem .5rem; border: 1px solid #dfe5ec; border-radius: .45rem; font-size: .8125rem; line-height: 1.25; }
    .dataTables_wrapper .dataTables_filter input { height: 2rem; margin-left: 0; padding: .25rem .55rem; border: 1px solid #dfe5ec; border-radius: .45rem; font-size: .8125rem; }
    .dataTables_info, .dataTables_paginate { color: #748094; font-size: .82rem; }
</style>
@endpush
@push('scripts')
<script>
$(function () {
    $('.bom-detail-table').each(function () {
        const table = $(this).DataTable({
            language: @include('admin.partials.datatable-language'),
            pageLength: 10, lengthMenu: [5, 10, 50, 100], order: [[2, 'asc']],
            columnDefs: [{ targets: [0, 1], orderable: false, searchable: false }],
            drawCallback: function () {
                const api = this.api();
                api.column(0, { page: 'current' }).nodes().each((cell, index) => cell.textContent = api.page.info().start + index + 1);
            },
        });
    });
});
</script>
@endpush
