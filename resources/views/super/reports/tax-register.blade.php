@extends('layouts.admin')
@section('title', __('ui.tax_register_report.title'))

@section('content')
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <h4 class="page-title mb-0">{{ __('ui.tax_register_report.title') }}</h4>
        <a class="btn btn-outline-primary" href="{{ route('super.reports.tax-register.export', ['from_date' => $fromDate, 'to_date' => $toDate]) }}">
            {{ __('ui.tax_register_report.export') }}
        </a>
    </div>
    @if ($errors->any())
        <ul class="alert alert-danger ps-4" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="GET" action="{{ route('super.reports.tax-register.index') }}" class="card mb-3">
        <div class="card-body d-flex flex-wrap align-items-end gap-3">
            <div>
                <label for="from_date" class="form-label">{{ __('ui.common.from_date') }}</label>
                <input type="date" name="from_date" id="from_date" class="form-control" value="{{ old('from_date', $fromDate) }}" required>
            </div>
            <div>
                <label for="to_date" class="form-label">{{ __('ui.common.to_date') }}</label>
                <input type="date" name="to_date" id="to_date" class="form-control" value="{{ old('to_date', $toDate) }}" required>
            </div>
            <button class="btn btn-primary">{{ __('ui.common.show') }}</button>
        </div>
    </form>

    <div class="row g-3 mb-3">
        @foreach (['incoming', 'outgoing'] as $kind)
            @php($summary = $totals->get($kind))
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <h6>{{ __('ui.tax_register_report.' . $kind) }}</h6>
                        <dl class="row mb-0">
                            <dt class="col-sm-6">{{ __('ui.tax_register_report.invoice_count') }}</dt>
                            <dd class="col-sm-6 text-sm-end">{{ $summary->invoice_count ?? 0 }}</dd>
                            <dt class="col-sm-6">{{ __('ui.outgoing_tax_invoice.tax_base') }}</dt>
                            <dd class="col-sm-6 text-sm-end">Rp {{ \App\Support\DisplayNumber::format($summary->tax_base ?? 0, 2) }}</dd>
                            <dt class="col-sm-6">{{ __('ui.outgoing_tax_invoice.tax_amount') }}</dt>
                            <dd class="col-sm-6 text-sm-end mb-0">Rp {{ \App\Support\DisplayNumber::format($summary->tax_amount ?? 0, 2) }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <caption class="caption-top px-3">{{ __('ui.tax_register_report.caption', ['from' => $fromDate, 'to' => $toDate]) }}</caption>
                <thead><tr>
                    <th scope="col">{{ __('ui.tax_register_report.kind') }}</th>
                    <th scope="col">{{ __('ui.outgoing_tax_invoice.number') }}</th>
                    <th scope="col">{{ __('ui.outgoing_tax_invoice.date') }}</th>
                    <th scope="col">{{ __('ui.tax_register_report.source') }}</th>
                    <th scope="col">{{ __('ui.tax_register_report.party') }}</th>
                    <th scope="col" class="text-end">{{ __('ui.outgoing_tax_invoice.tax_base') }} (Rp)</th>
                    <th scope="col" class="text-end">{{ __('ui.outgoing_tax_invoice.tax_amount') }} (Rp)</th>
                </tr></thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr>
                            <td>{{ __('ui.tax_register_report.' . $entry->kind) }}</td>
                            <td>{{ $entry->number }}</td>
                            <td class="text-nowrap">{{ $entry->tax_date }}</td>
                            <td>{{ $entry->source_number }}</td>
                            <td>{{ $entry->party_name }}</td>
                            <td class="text-end text-nowrap">{{ \App\Support\DisplayNumber::format($entry->tax_base, 2) }}</td>
                            <td class="text-end text-nowrap">{{ \App\Support\DisplayNumber::format($entry->tax_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">{{ __('ui.tax_register_report.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($entries->hasPages())
            <div class="card-footer">{{ $entries->links() }}</div>
        @endif
    </div>
@endsection
