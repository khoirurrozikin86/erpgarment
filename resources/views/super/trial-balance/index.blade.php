@extends('layouts.admin')
@section('title', __('ui.nav.trial_balance'))

@section('breadcrumb')
    <nav class="page-breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item">{{ __('ui.common.accounting') }}</li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('ui.nav.trial_balance') }}</li>
        </ol>
    </nav>
@endsection

@section('content')
    <h4 class="page-title mb-3">{{ __('ui.nav.trial_balance') }}</h4>

    <form method="GET" action="{{ route('super.trial-balance.index') }}" class="card mb-3">
        <div class="card-body">
            <div class="row align-items-end g-3">
                <div class="col-sm-6 col-md-auto">
                    <label for="from_date" class="form-label">{{ __('ui.common.from_date') }}</label>
                    <input id="from_date" name="from_date" type="date" class="form-control @error('from_date') is-invalid @enderror" value="{{ old('from_date', $fromDate) }}" required>
                    @error('from_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-sm-6 col-md-auto">
                    <label for="to_date" class="form-label">{{ __('ui.common.to_date') }}</label>
                    <input id="to_date" name="to_date" type="date" class="form-control @error('to_date') is-invalid @enderror" value="{{ old('to_date', $toDate) }}" required>
                    @error('to_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-auto">
                    <button type="submit" class="btn btn-primary">{{ __('ui.common.show') }}</button>
                </div>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <caption class="caption-top px-3">{{ __('ui.trial_balance.caption', ['from' => $fromDate, 'to' => $toDate]) }}</caption>
                <thead>
                    <tr>
                        <th scope="col" rowspan="2">{{ __('ui.common.code') }}</th>
                        <th scope="col" rowspan="2">{{ __('ui.common.account') }}</th>
                        <th scope="colgroup" colspan="2" class="text-center">{{ __('ui.general_ledger.opening_balance') }}</th>
                        <th scope="colgroup" colspan="2" class="text-center">{{ __('ui.general_ledger.period_total') }}</th>
                        <th scope="colgroup" colspan="2" class="text-center">{{ __('ui.general_ledger.closing_balance') }}</th>
                    </tr>
                    <tr>
                        @for ($group = 0; $group < 3; $group++)
                            <th scope="col" class="text-end">{{ __('ui.common.debit') }}</th>
                            <th scope="col" class="text-end">{{ __('ui.common.credit') }}</th>
                        @endfor
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td class="text-nowrap">{{ $row->code }}</td>
                            <th scope="row" class="fw-normal">
                                <a href="{{ route('super.general-ledger.index', ['account_id' => $row->id, 'from_date' => $fromDate, 'to_date' => $toDate]) }}">{{ $row->name }}</a>
                            </th>
                            @foreach ($row->amounts as $amount)
                                <td class="text-end text-nowrap">{{ \App\Support\DisplayNumber::format($amount, 2) }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">{{ __('ui.trial_balance.no_accounts') }}</td></tr>
                    @endforelse
                </tbody>
                @if ($rows->isNotEmpty())
                    <tfoot class="table-light">
                        <tr class="fw-semibold">
                            <th scope="row" colspan="2">{{ __('ui.common.total') }}</th>
                            @foreach ($totals as $amount)
                                <td class="text-end text-nowrap">{{ \App\Support\DisplayNumber::format($amount, 2) }}</td>
                            @endforeach
                        </tr>
                        <tr>
                            <th scope="row" colspan="2">{{ __('ui.trial_balance.difference') }}</th>
                            @foreach ($differences as $amount)
                                <td colspan="2" @class(['text-end text-nowrap', 'text-danger fw-semibold' => $amount != 0])>{{ \App\Support\DisplayNumber::format($amount, 2) }}</td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
@endsection
