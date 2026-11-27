@extends('layouts.admin')
@section('title', __('ui.nav.balance_sheet'))

@section('breadcrumb')
    <nav class="page-breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item">{{ __('ui.common.accounting') }}</li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('ui.nav.balance_sheet') }}</li>
        </ol>
    </nav>
@endsection

@section('content')
    <h4 class="page-title mb-3">{{ __('ui.nav.balance_sheet') }}</h4>

    <form method="GET" action="{{ route('super.balance-sheet.index') }}" class="card mb-3">
        <div class="card-body">
            <div class="row align-items-end g-3">
                <div class="col-sm-6 col-md-auto">
                    <label for="as_of" class="form-label">{{ __('ui.balance_sheet.report_date') }}</label>
                    <input id="as_of" name="as_of" type="date" class="form-control @error('as_of') is-invalid @enderror" value="{{ old('as_of', $asOf) }}" required>
                    @error('as_of')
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
            <table class="table align-middle mb-0">
                <caption class="caption-top px-3">{{ __('ui.balance_sheet.caption', ['date' => $asOf]) }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ __('ui.common.code') }}</th>
                        <th scope="col">{{ __('ui.common.account') }}</th>
                        <th scope="col" class="text-end">{{ __('ui.balance_sheet.amount') }}</th>
                    </tr>
                </thead>
                @foreach ($sections as $type => $accounts)
                    <tbody>
                        <tr class="table-light">
                            <th scope="rowgroup" colspan="3">{{ __('ui.balance_sheet.sections.' . $type) }}</th>
                        </tr>
                        @foreach ($accounts as $account)
                            <tr>
                                <td class="text-nowrap">{{ $account['code'] }}</td>
                                <th scope="row" class="fw-normal">{{ $account['name'] }}</th>
                                <td class="text-end text-nowrap">{{ \App\Support\DisplayNumber::format($account['amount'], 2) }}</td>
                            </tr>
                        @endforeach
                        <tr class="fw-semibold">
                            <th scope="row" colspan="2">{{ __('ui.balance_sheet.section_totals.' . $type) }}</th>
                            <td class="text-end text-nowrap">{{ \App\Support\DisplayNumber::format($totals[$type], 2) }}</td>
                        </tr>
                    </tbody>
                @endforeach
                <tfoot class="table-light">
                    <tr class="fw-semibold">
                        <th scope="row" colspan="2">{{ __('ui.balance_sheet.liabilities_and_equity') }}</th>
                        <td class="text-end text-nowrap">{{ \App\Support\DisplayNumber::format($liabilitiesAndEquity, 2) }}</td>
                    </tr>
                    <tr>
                        <th scope="row" colspan="2">{{ __('ui.balance_sheet.difference') }}</th>
                        <td @class(['text-end text-nowrap', 'text-danger fw-semibold' => $difference != 0])>{{ \App\Support\DisplayNumber::format($difference, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@endsection
