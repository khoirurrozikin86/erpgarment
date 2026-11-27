@extends('layouts.admin')
@section('title', __('ui.nav.general_ledger'))

@section('breadcrumb')
    <nav class="page-breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item">{{ __('ui.common.accounting') }}</li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('ui.nav.general_ledger') }}</li>
        </ol>
    </nav>
@endsection

@section('content')
    <h4 class="page-title mb-3">{{ __('ui.nav.general_ledger') }}</h4>

    <form method="GET" action="{{ route('super.general-ledger.index') }}" class="card mb-3">
        <div class="card-body">
            <div class="row align-items-end g-3">
                <div class="col-md">
                    <label for="account_id" class="form-label">{{ __('ui.common.account') }}</label>
                    <select id="account_id" name="account_id" class="form-select" required>
                        <option value="">{{ __('ui.general_ledger.select_account') }}</option>
                        @foreach ($accounts as $option)
                            <option value="{{ $option->id }}" @selected(old('account_id', $account?->id) == $option->id)>
                                {{ $option->code }} — {{ $option->name }}{{ $option->is_active ? '' : ' (' . __('ui.general_ledger.inactive') . ')' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-md-auto">
                    <label for="from_date" class="form-label">{{ __('ui.common.from_date') }}</label>
                    <input id="from_date" name="from_date" type="date" class="form-control" value="{{ old('from_date', $fromDate) }}" required>
                </div>
                <div class="col-sm-6 col-md-auto">
                    <label for="to_date" class="form-label">{{ __('ui.common.to_date') }}</label>
                    <input id="to_date" name="to_date" type="date" class="form-control" value="{{ old('to_date', $toDate) }}" required>
                </div>
                <div class="col-md-auto">
                    <button type="submit" class="btn btn-primary">{{ __('ui.common.show') }}</button>
                </div>
            </div>

            @if ($errors->hasAny(['account_id', 'from_date', 'to_date']))
                <ul class="text-danger mt-3 mb-0" role="alert">
                    @foreach (['account_id', 'from_date', 'to_date'] as $field)
                        @foreach ($errors->get($field) as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    @endforeach
                </ul>
            @endif
        </div>
    </form>

    @if ($report)
        <div class="card">
            <div class="card-header">
                <h6 class="mb-1">{{ $account->code }} — {{ $account->name }}</h6>
                <span class="text-muted">
                    {{ __('ui.general_ledger.normal_balance', ['side' => __('ui.common.' . $account->normal_balance)]) }}
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('ui.common.date') }}</th>
                            <th>{{ __('ui.modules.journal_number') }}</th>
                            <th>{{ __('ui.common.reference') }}</th>
                            <th>{{ __('ui.common.description_label') }}</th>
                            <th class="text-end">{{ __('ui.common.debit') }}</th>
                            <th class="text-end">{{ __('ui.common.credit') }}</th>
                            <th class="text-end">{{ __('ui.general_ledger.balance') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="table-light">
                            <th scope="row" colspan="6">{{ __('ui.general_ledger.opening_balance') }}</th>
                            <td class="text-end text-nowrap">Rp {{ \App\Support\DisplayNumber::format($report['openingBalance'], 2) }}</td>
                        </tr>
                        @forelse ($report['rows'] as $row)
                            <tr>
                                <td class="text-nowrap">{{ $row->journal_date }}</td>
                                <td>{{ $row->number }}</td>
                                <td>{{ $row->reference_number ?: '—' }}</td>
                                <td>{{ $row->description }}</td>
                                <td class="text-end text-nowrap">Rp {{ \App\Support\DisplayNumber::format($row->debit, 2) }}</td>
                                <td class="text-end text-nowrap">Rp {{ \App\Support\DisplayNumber::format($row->credit, 2) }}</td>
                                <td class="text-end text-nowrap">Rp {{ \App\Support\DisplayNumber::format($row->balance, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">{{ __('ui.general_ledger.no_movements') }}</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <th scope="row" colspan="4">{{ __('ui.general_ledger.period_total') }}</th>
                            <td class="text-end text-nowrap">Rp {{ \App\Support\DisplayNumber::format($report['totalDebit'], 2) }}</td>
                            <td class="text-end text-nowrap">Rp {{ \App\Support\DisplayNumber::format($report['totalCredit'], 2) }}</td>
                            <td></td>
                        </tr>
                        <tr>
                            <th scope="row" colspan="6">{{ __('ui.general_ledger.closing_balance') }}</th>
                            <td class="text-end text-nowrap fw-semibold">Rp {{ \App\Support\DisplayNumber::format($report['closingBalance'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif
@endsection
