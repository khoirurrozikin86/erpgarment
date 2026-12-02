@extends('layouts.admin')
@section('title', __('ui.dashboard.title'))
@section('content')
<div class="erp-overview">
    <div class="d-flex flex-wrap justify-content-between gap-3 align-items-start mb-4">
        <div><div class="text-primary small fw-bold">{{ $activeCompany ?? __('dashboard_flow.no_company') }}</div><h3 class="mt-1 mb-2">{{ __('dashboard_flow.title') }}</h3><p class="text-muted mb-0">{{ __('dashboard_flow.subtitle') }}</p></div>
        <span class="badge bg-light text-dark border p-3">{{ now()->translatedFormat('d M Y') }}</span>
    </div>
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <form class="card card-body mb-4" method="GET"><div class="d-flex flex-wrap gap-3 align-items-end"><div><label for="dash-from" class="form-label">{{ __('dashboard_flow.from') }}</label><input id="dash-from" type="date" class="form-control form-control-sm" name="from_date" value="{{ $filters['from_date'] }}" required></div><div><label for="dash-to" class="form-label">{{ __('dashboard_flow.to') }}</label><input id="dash-to" type="date" class="form-control form-control-sm" name="to_date" value="{{ $filters['to_date'] }}" required></div><button class="btn btn-primary btn-sm">{{ __('ui.common.show_data') }}</button><span class="text-muted small pb-1">{{ __('dashboard_flow.count_note') }}</span></div></form>
    @if($productionMonitoring)
        @php
            $productionStatusColors = [
                'draft' => 'secondary',
                'released' => 'info',
                'in_progress' => 'primary',
                'completed' => 'success',
                'cancelled' => 'danger',
            ];
            $formatQty = fn ($value) => \App\Support\DisplayNumber::format($value, 4);
        @endphp
        <section class="card mb-4" aria-labelledby="dashboard-production-monitoring">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5 id="dashboard-production-monitoring" class="mb-0">{{ __('dashboard_flow.monitoring') }}</h5>
                <a class="btn btn-sm btn-outline-primary" href="{{ route('super.material-orders.index') }}">{{ __('dashboard_flow.open') }}</a>
            </div>
            <div class="card-body">
                <p class="text-muted small mb-3">{{ __('dashboard_flow.monitoring_note') }}</p>
                <div class="row row-cols-2 row-cols-md-3 row-cols-xl-6 g-2 mb-3">
                    <div class="col">
                        <div class="border rounded p-2 h-100">
                            <div class="text-muted small">{{ __('dashboard_flow.orders') }}</div>
                            <strong class="fs-5">{{ $formatQty($productionMonitoring['counts']->sum()) }}</strong>
                        </div>
                    </div>
                    @foreach($productionStatusColors as $status => $color)
                        <div class="col">
                            <div class="border rounded p-2 h-100">
                                <span class="badge text-bg-{{ $color }}">{{ __('dashboard_flow.status_'.$status) }}</span>
                                <strong class="d-block fs-5 mt-1">{{ $formatQty($productionMonitoring['counts']->get($status, 0)) }}</strong>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="table-responsive border rounded-3">
                    <table class="table table-hover align-middle mb-0 production-monitor-table">
                        <thead><tr>
                            <th>{{ __('dashboard_flow.order_number') }}</th>
                            <th>{{ __('dashboard_flow.buyer') }}</th>
                            <th>{{ __('dashboard_flow.status') }}</th>
                            <th class="text-end">{{ __('dashboard_flow.planned') }}</th>
                            <th class="text-end">{{ __('production_progress.finished_goods') }}</th>
                            <th class="text-end">{{ __('ui.common.actions') }}</th>
                        </tr></thead>
                        <tbody>
                            @forelse($productionMonitoring['recent'] as $order)
                                @php
                                    $progress = $order->target_quantity > 0
                                        ? (int) floor(min(1, max(0, $order->finished_quantity / $order->target_quantity)) * 100)
                                        : null;
                                @endphp
                                <tr>
                                    <th scope="row" class="fw-semibold text-nowrap">
                                        <div class="d-flex align-items-center gap-2">
                                            @if ($order->image_url)
                                                <img class="production-monitor-photo rounded border" src="{{ $order->image_url }}"
                                                    alt="" width="40" height="40" loading="lazy">
                                            @endif
                                            <span>{{ $order->number }}</span>
                                        </div>
                                    </th>
                                    <td>{{ $order->buyer?->name ?? '—' }}</td>
                                    <td><span class="badge rounded-pill text-nowrap text-bg-{{ $productionStatusColors[$order->progress_status] }}">{{ __('dashboard_flow.status_'.$order->progress_status) }}</span></td>
                                    <td class="text-end">{{ $formatQty($order->target_quantity) }}</td>
                                    <td class="text-end">
                                        <div class="fw-semibold">{{ $formatQty($order->finished_quantity) }}</div>
                                        @if($progress !== null)
                                            <div class="production-monitor-progress d-flex align-items-center gap-2 mt-1">
                                                <div class="progress flex-grow-1" role="progressbar" aria-label="{{ __('production_progress.finished_goods') }} — {{ $order->number }}" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100">
                                                    <div class="progress-bar" style="width: {{ $progress }}%"></div>
                                                </div>
                                                <span class="small text-muted" aria-hidden="true">{{ $progress }}%</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a class="btn btn-sm btn-outline-primary text-nowrap" href="{{ route('super.material-orders.progress', $order->id) }}">{{ __('production_progress.title') }} <span aria-hidden="true">→</span></a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">{{ __('dashboard_flow.monitoring_empty') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif
    @if($queues)<div class="card mb-4"><div class="card-body"><h5 class="mb-1">{{ __('dashboard_flow.attention') }}</h5><p class="small text-muted">{{ __('dashboard_flow.queue_note') }}</p><div class="row g-3 mt-1">@foreach($queues as $queue)<div class="col-sm-6 col-xl-3"><a class="queue d-flex justify-content-between align-items-center" href="{{ route($queue['route']) }}"><div>{{ __('dashboard_flow.'.$queue['key']) }}<div class="text-muted small">{{ __('dashboard_flow.'.($queue['shared']?'shared':'company')) }}</div></div><strong class="fs-4">{{ number_format($queue['count']) }}</strong></a></div>@endforeach</div></div></div>@endif
    @php
        $workflowGroups = array_intersect(['ppic', 'inbound', 'warehouse', 'production', 'subcontract', 'outbound', 'machines', 'scrap', 'returns'], array_keys($flow));
    @endphp
    @if ($workflowGroups)
        <section class="card mb-4" aria-labelledby="dashboard-workflow">
            <div class="card-body">
                <h5 id="dashboard-workflow" class="mb-2">{{ __('dashboard_flow.workflow') }}</h5>
                <div class="flow-grid">
                    @foreach ($workflowGroups as $group)
                        <details class="flow-step" name="dashboard-workflow-groups">
                            <summary>{{ __('dashboard_flow.'.$group) }}</summary>
                            <ul class="step-links list-unstyled mb-0">
                                @foreach ($flow[$group] as $link)
                                    <li><a href="{{ route($link['route']) }}">{{ __($link['label']) }}</a></li>
                                @endforeach
                            </ul>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
    @if($master)<div class="card"><div class="card-body"><h5>{{ __('dashboard_flow.master') }}</h5><p class="small text-muted mt-2">{{ __('dashboard_flow.master_note') }}</p><div class="row g-3 mt-1">@foreach($master as $type=>$count)<div class="col-6 col-md-3"><div class="text-muted small">{{ __('dashboard_flow.'.$type) }}</div><strong class="fs-4">{{ number_format($count) }}</strong></div>@endforeach</div></div></div>@endif
</div>
@endsection
@push('styles')
<style>
.erp-overview a{text-decoration:none}
.erp-overview .production-monitor-table > :not(caption) > * > * {
    padding: .65rem .85rem;
    font-variant-numeric: tabular-nums;
}
.production-monitor-table thead th {
    --bs-table-bg: var(--bs-tertiary-bg);
    white-space: nowrap;
}
.production-monitor-photo {
    flex: 0 0 40px;
    object-fit: cover;
}
.production-monitor-table tbody tr:last-child > * {
    border-bottom: 0;
}
.production-monitor-progress {
    min-width: 7rem;
    max-width: 10rem;
    margin-inline-start: auto;
}
.production-monitor-progress .progress {
    height: .3rem;
}
.production-monitor-progress span {
    min-width: 2.5rem;
}
.queue{background:#fff9ec;border:1px solid #f3e4c3;padding:14px;border-radius:8px;color:#664c22;gap:12px}
.flow-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    align-items: start;
    gap: .5rem;
}
.flow-step {
    border: 1px solid var(--bs-border-color);
    border-radius: .5rem;
    min-width: 0;
}
.flow-step summary {
    cursor: pointer;
    padding: .4rem .65rem;
    font-size: .875rem;
    font-weight: 600;
}
.flow-step[open] summary {
    border-bottom: 1px solid var(--bs-border-color);
}
.step-links {
    padding: .25rem .65rem;
}
.step-links a {
    display: block;
    padding: .3rem 0;
    color: var(--bs-body-color);
    overflow-wrap: anywhere;
}
.step-links a:hover {
    color: var(--bs-primary);
}
@media(max-width:1100px){.flow-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:650px){.flow-grid{grid-template-columns:1fr}.erp-overview h3{font-size:23px}}
</style>
@endpush
