@extends('layouts.admin')
@section('title', __('ui.tax_rates.title'))

@section('content')
    <h4 class="page-title mb-3">{{ __('ui.tax_rates.title') }}</h4>
    @if (session('tax_rate_saved'))
        <div class="alert alert-success" role="status">{{ session('tax_rate_saved') }}</div>
    @endif
    @if ($errors->any())
        <ul class="alert alert-danger ps-4" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @can('tax-rate.save')
        <form method="POST" action="{{ route('super.tax-rates.store') }}" class="card mb-3">
            @csrf
            <div class="card-body">
                <p class="text-muted">{{ __('ui.tax_rates.instructions') }}</p>
                <div class="row g-3 align-items-end">
                    <div class="col-sm-auto">
                        <label for="code" class="form-label">{{ __('ui.common.code') }}</label>
                        <input name="code" id="code" class="form-control text-uppercase" value="{{ old('code') }}"
                            maxlength="30" pattern="[A-Za-z0-9_\-]{1,30}" required>
                    </div>
                    <div class="col-sm">
                        <label for="name" class="form-label">{{ __('ui.common.name') }}</label>
                        <input name="name" id="name" class="form-control" value="{{ old('name') }}" maxlength="100" required>
                    </div>
                    <div class="col-sm-auto">
                        <label for="effective_date" class="form-label">{{ __('ui.tax_rates.effective_date') }}</label>
                        <input type="date" name="effective_date" id="effective_date" class="form-control" min="1900-01-02"
                            value="{{ old('effective_date', today()->toDateString()) }}" required>
                    </div>
                    <div class="col-sm-auto">
                        <label for="percentage" class="form-label">{{ __('ui.tax_rates.rate') }}</label>
                        <input type="number" name="percentage" id="percentage" class="form-control" value="{{ old('percentage') }}" min="0" max="100" step="0.0001" required>
                    </div>
                    <div class="col-sm">
                        <label for="reference" class="form-label">{{ __('ui.common.reference') }}</label>
                        <input name="reference" id="reference" class="form-control" maxlength="150" value="{{ old('reference') }}">
                    </div>
                    <div class="col-sm-auto"><button class="btn btn-primary">{{ __('ui.common.save') }}</button></div>
                </div>
            </div>
        </form>
    @endcan

    <div class="card">
        <form method="GET" action="{{ route('super.tax-rates.index') }}" class="card-header d-flex flex-wrap gap-2 align-items-center">
            <label for="code_filter" class="form-label mb-0">{{ __('ui.common.code') }}</label>
            <select name="code_filter" id="code_filter" class="form-select form-select-sm w-auto">
                <option value="">{{ __('ui.tax_rates.all') }}</option>
                @foreach ($codes as $option)
                    <option value="{{ $option }}" @selected($code === $option)>{{ $option }}</option>
                @endforeach
            </select>
            <button class="btn btn-outline-secondary btn-sm">{{ __('ui.common.show') }}</button>
        </form>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>
                    <th>{{ __('ui.common.code') }}</th>
                    <th>{{ __('ui.common.name') }}</th>
                    <th>{{ __('ui.tax_rates.effective_date') }}</th>
                    <th scope="col" class="text-end">{{ __('ui.tax_rates.rate') }}</th>
                    <th>{{ __('ui.common.reference') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($rates as $rate)
                        <tr>
                            <td>{{ $rate->code }}</td>
                            <td>{{ $rate->name }}</td>
                            <td>{{ $rate->effective_date->toDateString() }}</td>
                            <td class="text-end text-nowrap">{{ \App\Support\DisplayNumber::format($rate->percentage, 4) }}%</td>
                            <td>{{ $rate->reference ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">{{ __('ui.tax_rates.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($rates->hasPages())
            <div class="card-footer">{{ $rates->links() }}</div>
        @endif
    </div>
@endsection
