@extends('layouts.admin')
@section('title', __('ui.exchange_rates.title'))

@section('content')
    <h4 class="page-title mb-3">{{ __('ui.exchange_rates.title') }}</h4>
    @if (session('exchange_rate_saved'))
        <div class="alert alert-success" role="status">{{ session('exchange_rate_saved') }}</div>
    @endif
    @if ($errors->any())
        <ul class="alert alert-danger ps-4" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @can('exchange-rate.save')
        <form method="POST" action="{{ route('super.exchange-rates.store') }}" class="card mb-3">
            @csrf
            <div class="card-body">
                <p class="text-muted">{{ __('ui.exchange_rates.instructions') }}</p>
                <div class="row g-3 align-items-end">
                    <div class="col-sm-auto">
                        <label for="currency" class="form-label">{{ __('ui.common.currency') }}</label>
                        <input name="currency" id="currency" class="form-control text-uppercase" value="{{ old('currency') }}" placeholder="USD"
                            maxlength="3" pattern="[A-Za-z]{3}" required>
                    </div>
                    <div class="col-sm-auto">
                        <label for="effective_date" class="form-label">{{ __('ui.exchange_rates.effective_date') }}</label>
                        <input type="date" name="effective_date" id="effective_date" class="form-control" min="1900-01-02"
                            value="{{ old('effective_date', today()->toDateString()) }}" required>
                    </div>
                    <div class="col-sm-auto">
                        <label for="rate" class="form-label">{{ __('ui.exchange_rates.rate') }}</label>
                        <input type="number" name="rate" id="rate" class="form-control" value="{{ old('rate') }}" min="0.000001" max="100000000" step="0.000001" required>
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
        <form method="GET" action="{{ route('super.exchange-rates.index') }}" class="card-header d-flex flex-wrap gap-2 align-items-center">
            <label for="currency_filter" class="form-label mb-0">{{ __('ui.common.currency') }}</label>
            <select name="currency_filter" id="currency_filter" class="form-select form-select-sm w-auto">
                <option value="">{{ __('ui.exchange_rates.all') }}</option>
                @foreach ($currencies as $code)
                    <option value="{{ $code }}" @selected($currency === $code)>{{ $code }}</option>
                @endforeach
            </select>
            <button class="btn btn-outline-secondary btn-sm">{{ __('ui.common.show') }}</button>
        </form>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>
                    <th>{{ __('ui.common.currency') }}</th>
                    <th>{{ __('ui.exchange_rates.effective_date') }}</th>
                    <th scope="col" class="text-end">{{ __('ui.exchange_rates.rate') }}</th>
                    <th>{{ __('ui.common.reference') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($rates as $rate)
                        <tr>
                            <td>{{ $rate->currency }}</td>
                            <td>{{ $rate->effective_date->toDateString() }}</td>
                            <td class="text-end text-nowrap">Rp {{ \App\Support\DisplayNumber::format($rate->rate, 6) }}</td>
                            <td>{{ $rate->reference ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">{{ __('ui.exchange_rates.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($rates->hasPages())
            <div class="card-footer">{{ $rates->links() }}</div>
        @endif
    </div>
@endsection
