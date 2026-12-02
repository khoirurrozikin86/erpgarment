@extends('layouts.admin')
@section('title', 'BC 2.4')
@section('content')
<div class="card">
    <div class="card-header bg-primary text-white">BC 2.4</div>
    <div class="card-body">
        @if (session('status'))
            <p class="alert alert-success">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p class="alert alert-danger">{{ $errors->first() }}</p>
        @endif
        @if ($document)
            <form method="POST" action="{{ route('super.scrap-bc24.update', ['type' => $type, 'document' => $document]) }}" class="border rounded p-3 mb-4">
                @csrf
                @method('PUT')
                <h6>{{ $document->number }} · {{ $document->scrapProduct?->code }} · {{ $document->scrapProduct?->name }}</h6>
                <div class="row g-3 align-items-end">
                    <div class="col-md">
                        <label class="form-label" for="bc24_number">{{ __('kite_reports.bc24_number') }}</label>
                        <input class="form-control" id="bc24_number" name="bc24_number" maxlength="100" required value="{{ old('bc24_number', $document->bc24_number) }}">
                    </div>
                    <div class="col-md">
                        <label class="form-label" for="bc24_date">{{ __('kite_reports.bc24_date') }}</label>
                        <input class="form-control" type="date" id="bc24_date" name="bc24_date" required value="{{ old('bc24_date', $document->bc24_date) }}">
                    </div>
                    <div class="col-md">
                        <label class="form-label" for="bc24_value">{{ __('kite_reports.columns.value') }}</label>
                        <input class="form-control" type="number" min="0" step="0.0001" id="bc24_value" name="bc24_value" required value="{{ old('bc24_value', $document->bc24_value) }}">
                    </div>
                    <div class="col-md-auto">
                        <button class="btn btn-primary">{{ __('ui.common.save') }}</button>
                    </div>
                </div>
            </form>
        @endif
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-end mb-3">
            <div>
                <label class="form-label" for="type">{{ __('kite_reports.columns.scrap_source') }}</label>
                <select class="form-select" name="type" id="type">
                    @can('scrap-receipts.update')
                        <option value="receipt" @selected($type === 'receipt')>{{ __('kite_reports.scrap_receipt') }}</option>
                    @endcan
                    @can('scrap-issues.update')
                        <option value="issue" @selected($type === 'issue')>{{ __('kite_reports.scrap_issue') }}</option>
                    @endcan
                </select>
            </div>
            <div>
                <label class="form-label" for="search">{{ __('bc_reports.search') }}</label>
                <input class="form-control" name="search" id="search" value="{{ $search }}">
            </div>
            <button class="btn btn-outline-primary">{{ __('bc_reports.show_data') }}</button>
        </form>
        <div class="table-responsive">
            <table class="table table-sm table-bordered">
                <thead>
                    <tr>
                        <th>{{ __('kite_reports.columns.scrap_document') }}</th>
                        <th>{{ __('kite_reports.columns.scrap_date') }}</th>
                        <th>{{ __('kite_reports.columns.name') }}</th>
                        <th>{{ __('kite_reports.columns.qty') }}</th>
                        <th>{{ __('kite_reports.bc24_number') }}</th>
                        <th>{{ __('kite_reports.bc24_date') }}</th>
                        <th>{{ __('kite_reports.columns.value') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($documents as $row)
                        <tr>
                            <td><a href="{{ route('super.scrap-bc24.index', ['type' => $type, 'document' => $row->id, 'search' => $search, 'page' => $documents->currentPage()]) }}">{{ $row->number }}</a></td>
                            <td>{{ $row->{$dateColumn}?->toDateString() }}</td>
                            <td>{{ $row->scrapProduct?->name }}</td>
                            <td>{{ \App\Support\DisplayNumber::format((float) $row->quantity, 4) }}</td>
                            <td>{{ $row->bc24_number ?? '—' }}</td>
                            <td>{{ $row->bc24_date ?? '—' }}</td>
                            <td>{{ $row->bc24_value === null ? '—' : \App\Support\DisplayNumber::format((float) $row->bc24_value, 4) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7">{{ __('ui.common.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $documents->links() }}
    </div>
</div>
@endsection
