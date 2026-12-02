@extends('layouts.admin')
@section('title', $title)
@section('content')
@php
    $headers = \App\Domain\Customs\Queries\KiteInventoryReportQuery::headers($report);
    $groups = array_filter($headers, 'is_array');
    $numericColumns = \App\Domain\Customs\Queries\KiteInventoryReportQuery::numericColumns($report);
    $columns = \Illuminate\Support\Arr::flatten($headers, 1);
    $traceRoute = match ($report) {
        'pemasukan-bahan-baku' => 'super.reports.kite.pemasukan-bahan-baku.trace',
        'pengeluaran-hasil-produksi' => 'super.reports.kite.pengeluaran-hasil-produksi.trace',
        default => null,
    };
    $traceColumn = array_search('sku_code', $columns, true);
@endphp
<div class="card">
    <div class="card-header bg-primary text-white">{{ $title }}</div>
    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        <form method="GET" class="d-flex flex-wrap gap-3 align-items-end mb-3">
            <div>
                <label class="form-label" for="kite-from">{{ __('bc_reports.period') }}</label>
                <input class="form-control" type="date" name="from_date" id="kite-from" value="{{ $filters['from_date'] }}" required>
            </div>
            <div>
                <label class="form-label" for="kite-to">{{ __('bc_reports.to') }}</label>
                <input class="form-control" type="date" name="to_date" id="kite-to" value="{{ $filters['to_date'] }}" required>
            </div>
            <button class="btn btn-primary" type="submit">{{ __('bc_reports.show_data') }}</button>
            <button class="btn btn-outline-primary" type="submit" name="export" value="1">{{ __('bc_reports.export_excel') }}</button>
            @if ($canExportAll)
                <button class="btn btn-outline-primary" type="submit" name="export_all" value="1">{{ __('kite_reports.export_all') }}</button>
            @endif
        </form>
        @if (in_array($report, ['mutasi-bahan-baku', 'mutasi-hasil-produksi'], true))
            <p class="small text-muted">{{ __('kite_reports.notes.mutation') }}</p>
        @elseif ($report === 'pemasukan-bahan-baku')
            <p class="small text-muted">{{ __('kite_reports.notes.receipt') }}</p>
        @elseif ($report === 'wip-subkontrak')
            <p class="small text-muted">{{ __('kite_reports.notes.wip_subcontract') }}</p>
        @elseif ($report === 'pengeluaran-hasil-produksi')
            <p class="small text-muted">{{ __('kite_reports.notes.destination') }}</p>
        @elseif ($report === 'waste-scrap')
            <p class="small text-muted">{{ __('kite_reports.notes.scrap') }}</p>
        @endif
        <div class="table-responsive">
            <table id="kite-report-table" class="table table-bordered table-striped table-sm align-middle text-nowrap">
                <thead class="text-center">
                    <tr>
                        @foreach ($headers as $group => $label)
                            @if (is_array($label))
                                <th scope="colgroup" colspan="{{ count($label) }}">{{ __('kite_reports.columns.'.$group) }}</th>
                            @else
                                <th scope="col" rowspan="{{ $groups ? 2 : 1 }}">{{ __('kite_reports.columns.'.$label) }}</th>
                            @endif
                        @endforeach
                    </tr>
                    @if ($groups)
                        <tr>
                            @foreach ($groups as $labels)
                                @foreach ($labels as $label)
                                    <th scope="col">{{ __('kite_reports.columns.'.$label) }}</th>
                                @endforeach
                            @endforeach
                        </tr>
                    @endif
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td class="text-end">{{ $loop->iteration }}</td>
                            @foreach (\Illuminate\Support\Arr::except($row, ['trace']) as $value)
                                @if (in_array($loop->iteration, $numericColumns, true))
                                    <td class="text-end" data-order="{{ $value }}">{{ filled($value) ? \App\Support\DisplayNumber::format((float) $value, 4) : '—' }}</td>
                                @elseif ($traceRoute && $loop->iteration === $traceColumn && !empty($row['trace']['product']) && filled($value))
                                    <td><a href="{{ route($traceRoute, $row['trace']) }}">{{ $value }}</a></td>
                                @else
                                    <td>{{ filled($value) ? $value : '—' }}</td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    $('#kite-report-table').DataTable({
        scrollX: true,
        autoWidth: false,
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        order: [],
        columnDefs: [{ targets: 0, orderable: false, searchable: false }],
        language: @include('admin.partials.datatable-language')
    });
});
</script>
@endpush
