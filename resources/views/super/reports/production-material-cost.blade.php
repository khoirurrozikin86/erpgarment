@extends('layouts.admin')
@section('title', __('ui.production_material_cost.title'))

@section('content')
    <h4 class="page-title mb-3">{{ __('ui.production_material_cost.title') }}</h4>
    @if ($errors->any())
        <ul class="alert alert-danger ps-4" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="GET" action="{{ route('super.reports.production-material-cost.index') }}" class="card mb-3">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="mo" class="form-label">{{ __('ui.raw_material_order.mo_number') }}</label>
                    <select name="mo" id="mo" class="form-select" required>
                        <option value="">{{ __('ui.raw_material_order.select_mo') }}</option>
                        @foreach ($orders as $option)
                            <option value="{{ $option->number }}" @selected(old('mo', $order?->number) === $option->number)>{{ $option->number }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-auto">
                    <label for="from_date" class="form-label">{{ __('ui.common.from_date') }}</label>
                    <input type="date" name="from_date" id="from_date" class="form-control" value="{{ old('from_date', $fromDate) }}">
                </div>
                <div class="col-sm-auto">
                    <label for="to_date" class="form-label">{{ __('ui.common.to_date') }}</label>
                    <input type="date" name="to_date" id="to_date" class="form-control" value="{{ old('to_date', $toDate) }}">
                </div>
                <div class="col-sm-auto">
                    <button class="btn btn-primary">{{ __('ui.common.show') }}</button>
                </div>
            </div>
        </div>
    </form>

    @if ($order)
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                    <div>
                        <h6 class="mb-1">{{ $order->number }} @if ($order->buyer_po_number) · {{ $order->buyer_po_number }} @endif</h6>
                        <span class="text-muted">{{ __('ui.production_material_cost.total') }}</span>
                        <strong class="ms-2">{{ \App\Support\DisplayNumber::format($total, 2) }}</strong>
                    </div>
                    @can('production-orders.view')
                        <a href="{{ route('super.material-orders.progress', $order) }}" class="btn btn-outline-secondary btn-sm align-self-start">{{ __('production_progress.title') }}</a>
                    @endcan
                </div>
                <p class="text-muted mb-0 mt-2">{{ __('ui.production_material_cost.scope') }}</p>
            </div>
        </div>

        <div class="card">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr>
                        <th scope="col">{{ __('ui.common.date') }}</th>
                        <th scope="col">{{ __('ui.production_material_cost.mis') }}</th>
                        <th scope="col">{{ __('ui.common.item_code') }}</th>
                        <th scope="col">{{ __('ui.common.item_name') }}</th>
                        <th scope="col">{{ __('ui.workflow.color') }}</th>
                        <th scope="col">{{ __('ui.workflow.size') }}</th>
                        <th scope="col" class="text-end">{{ __('ui.production_material_cost.issued') }}</th>
                        <th scope="col">{{ __('ui.common.unit') }}</th>
                        <th scope="col" class="text-end">{{ __('ui.production_material_cost.cost') }}</th>
                    </tr></thead>
                    <tbody>
                        @forelse ($entries as $entry)
                            <tr>
                                <td class="text-nowrap">{{ $entry->issue_date }}</td>
                                <td>{{ $entry->mis_number }}</td>
                                <td>{{ $entry->code }}</td>
                                <td>{{ $entry->name }}</td>
                                <td>{{ $entry->color ?: '—' }}</td>
                                <td>{{ $entry->size ?: '—' }}</td>
                                <td class="text-end">{{ \App\Support\DisplayNumber::format($entry->issued_quantity, 4) }}</td>
                                <td>{{ $entry->unit_name ?: '—' }}</td>
                                <td class="text-end text-nowrap">{{ \App\Support\DisplayNumber::format($entry->cost_amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-4">{{ __('ui.production_material_cost.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($entries->hasPages())
                <div class="card-footer">{{ $entries->links() }}</div>
            @endif
        </div>
    @endif
@endsection
