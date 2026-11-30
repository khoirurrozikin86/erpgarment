@extends('layouts.admin')
@section('title', __('ui.general_cash.' . $direction))

@section('content')
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <h4 class="page-title mb-0">{{ __('ui.general_cash.' . $direction) }}</h4>
        <a class="btn btn-outline-secondary btn-sm" href="{{ route('super.cash-bank.index') }}">{{ __('ui.nav.cash_bank') }}</a>
    </div>
    @if (session('general_cash_saved'))
        <div class="alert alert-success" role="status">{{ session('general_cash_saved') }}</div>
    @endif
    @if ($errors->any())
        <ul class="alert alert-danger ps-4" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @can('cash-bank.create')
        @if ($accounts->isEmpty())
            <div class="alert alert-info">{{ __('ui.general_cash.missing_accounts') }}</div>
        @else
            <form method="POST" action="{{ route('super.general-cash-transactions.store', $direction) }}" class="card mb-3">
                @csrf
                <input type="hidden" name="request_id" value="{{ old('request_id', $requestId) }}">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="cash_bank_account_id" class="form-label">{{ __('ui.customer_invoice.payment_account') }}</label>
                            <select id="cash_bank_account_id" name="cash_bank_account_id" class="form-select" required>
                                <option value="">{{ __('ui.common.choose_account') }}</option>
                                @foreach ($accounts as $account)
                                    <option value="{{ $account->id }}" @selected(old('cash_bank_account_id') == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="counter_chart_account_id" class="form-label">{{ __('ui.general_cash.counter_account') }}</label>
                            <select id="counter_chart_account_id" name="counter_chart_account_id" class="form-select" required>
                                <option value="">{{ __('ui.common.choose_account') }}</option>
                                @foreach ($counterAccounts as $account)
                                    <option value="{{ $account->id }}" @selected(old('counter_chart_account_id') == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <label for="transaction_date" class="form-label">{{ __('ui.common.date') }}</label>
                            <input type="date" id="transaction_date" name="transaction_date" class="form-control"
                                value="{{ old('transaction_date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required>
                        </div>
                        <div class="col-sm-4">
                            <label for="amount" class="form-label">{{ __('ui.general_cash.amount') }} (Rp)</label>
                            <input type="number" id="amount" name="amount" class="form-control" min="0.01" step="0.01" value="{{ old('amount') }}" required>
                        </div>
                        <div class="col-sm-4">
                            <label for="reference_number" class="form-label">{{ __('ui.common.reference') }}</label>
                            <input id="reference_number" name="reference_number" class="form-control" maxlength="150" value="{{ old('reference_number') }}">
                        </div>
                        <div class="col-12">
                            <label for="description" class="form-label">{{ __('ui.common.description_label') }}</label>
                            <input id="description" name="description" class="form-control" maxlength="255" value="{{ old('description') }}" required>
                        </div>
                    </div>
                </div>
                <div class="card-footer text-end"><button class="btn btn-primary">{{ __('ui.common.save') }}</button></div>
            </form>
        @endif
    @endcan

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>
                    <th>{{ __('ui.common.date') }}</th>
                    <th>{{ __('ui.customer_invoice.payment_account') }}</th>
                    <th>{{ __('ui.general_cash.counter_account') }}</th>
                    <th>{{ __('ui.common.description_label') }}</th>
                    <th>{{ __('ui.common.reference') }}</th>
                    <th class="text-end">{{ __('ui.general_cash.amount') }} (Rp)</th>
                </tr></thead>
                <tbody>
                    @forelse ($transactions as $transaction)
                        <tr>
                            <td class="text-nowrap">{{ $transaction->transaction_date->toDateString() }}</td>
                            <td>{{ $transaction->account?->code }} — {{ $transaction->account?->name }}</td>
                            <td>{{ $transaction->counterAccount ? $transaction->counterAccount->code . ' — ' . $transaction->counterAccount->name : '—' }}</td>
                            <td>{{ $transaction->description }}</td>
                            <td>{{ $transaction->reference_number ?: '—' }}</td>
                            <td class="text-end text-nowrap">{{ \App\Support\DisplayNumber::format($transaction->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">{{ __('ui.general_cash.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($transactions->hasPages())
            <div class="card-footer">{{ $transactions->links() }}</div>
        @endif
    </div>
@endsection
