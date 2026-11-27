@extends('layouts.admin')
@section('title', __('ui.accounting_period.title'))

@section('breadcrumb')
    <nav class="page-breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item">{{ __('ui.common.accounting') }}</li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('ui.accounting_period.title') }}</li>
        </ol>
    </nav>
@endsection

@section('content')
    <h4 class="page-title mb-3">{{ __('ui.accounting_period.title') }}</h4>

    @if (session('period_status'))
        <div class="alert alert-success" role="status">{{ session('period_status') }}</div>
    @endif

    @error('accounting')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    <form method="post" action="{{ route('super.accounting-periods.close') }}" class="card mb-3">
        @csrf
        <div class="card-body">
            <h5 class="mb-2">{{ __('ui.accounting_period.annual_close') }}</h5>
            <p class="text-muted">{{ __('ui.accounting_period.explanation') }}</p>
            @if ($suggestedYear < now()->year)
                <div class="row g-3">
                    <div class="col-sm-auto">
                        <label for="year" class="form-label">{{ __('ui.accounting_period.year') }}</label>
                        <input type="number" id="year" name="year" class="form-control @error('year') is-invalid @enderror"
                            value="{{ old('year', $suggestedYear) }}" min="{{ $latest ? $suggestedYear : 1900 }}"
                            max="{{ $latest ? $suggestedYear : now()->year - 1 }}" required>
                        @error('year')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-sm-auto align-self-start">
                        <label class="form-label d-none d-sm-block" aria-hidden="true">&nbsp;</label>
                        <button class="btn btn-primary" type="submit">{{ __('ui.accounting_period.close_button') }}</button>
                    </div>
                </div>
            @else
                <p class="mb-0">{{ __('ui.accounting_period.past_year') }}</p>
            @endif
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <caption class="caption-top px-3">{{ __('ui.accounting_period.history') }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ __('ui.accounting_period.through') }}</th>
                        <th scope="col">{{ __('ui.modules.journal_number') }}</th>
                        <th scope="col">{{ __('ui.common.status') }}</th>
                        <th scope="col">{{ __('ui.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($history as $closure)
                        <tr>
                            <th scope="row" class="text-nowrap">{{ $closure->closed_through->toDateString() }}</th>
                            <td>
                                @forelse ($closure->journals->sortBy('id') as $journal)
                                    <div>{{ $journal->number }}</div>
                                @empty
                                    <span class="text-muted">{{ __('ui.accounting_period.no_journal') }}</span>
                                @endforelse
                            </td>
                            <td>{{ __('ui.accounting_period.' . ($closure->reopened_at ? 'status_reopened' : 'status_closed')) }}</td>
                            <td>
                                @if ($latest?->id === $closure->id && auth()->user()->hasRole('super_admin'))
                                    @can('accounting-period.reopen')
                                        <form method="post" action="{{ route('super.accounting-periods.reopen', $closure->id) }}">
                                            @csrf
                                            <button class="btn btn-outline-secondary btn-sm" type="submit">{{ __('ui.accounting_period.reopen_button') }}</button>
                                        </form>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">{{ __('ui.accounting_period.no_history') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
