@extends('layouts.admin')
@section('title', __('ui.cash_bank_transfer.title'))

@section('content')
    <h4 class="page-title mb-3">{{ __('ui.cash_bank_transfer.title') }}</h4>
    @if (session('transfer_saved'))
        <div class="alert alert-success" role="status">{{ session('transfer_saved') }}</div>
    @endif
    @if ($errors->any())
        <ul class="alert alert-danger ps-4" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @can('cash-bank.transfer')
        @if ($accounts->count() >= 2)
            <form method="POST" action="{{ route('super.cash-bank-transfers.store') }}" class="card mb-3">
                @csrf
                <input type="hidden" name="request_id" value="{{ old('request_id', $requestId) }}">
                <div class="card-body">
                    <div class="row g-3">
                        @foreach (['from', 'to'] as $side)
                            @php($field = $side . '_account_id')
                            <div class="col-md-6">
                                <label class="form-label" for="{{ $field }}">{{ __('ui.cash_bank_transfer.' . $side) }}</label>
                                <select name="{{ $field }}" id="{{ $field }}" class="form-select" required>
                                    <option value="">{{ __('ui.common.choose_account') }}</option>
                                    @foreach ($accounts as $account)
                                        <option value="{{ $account->id }}" @selected(old($field) == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                        <div class="col-sm-4">
                            <label class="form-label" for="transfer_date">{{ __('ui.cash_bank_transfer.date') }}</label>
                            <input type="date" name="transfer_date" id="transfer_date" class="form-control" max="{{ today()->toDateString() }}"
                                value="{{ old('transfer_date', today()->toDateString()) }}" required>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label" for="amount">{{ __('ui.cash_bank_transfer.amount') }} (Rp)</label>
                            <input type="number" name="amount" id="amount" class="form-control" min="0.01" step="0.01" value="{{ old('amount') }}" required>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label" for="reference_number">{{ __('ui.common.reference') }}</label>
                            <input name="reference_number" id="reference_number" class="form-control" maxlength="150" value="{{ old('reference_number') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="notes">{{ __('ui.common.notes') }}</label>
                            <input name="notes" id="notes" class="form-control" maxlength="255" value="{{ old('notes') }}">
                        </div>
                    </div>
                </div>
                <div class="card-footer text-end"><button class="btn btn-primary">{{ __('ui.cash_bank_transfer.post') }}</button></div>
            </form>
        @else
            <div class="alert alert-info">{{ __('ui.cash_bank_transfer.missing_accounts') }}</div>
        @endif
    @endcan

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>
                    <th>{{ __('ui.cash_bank_transfer.date') }}</th>
                    <th>{{ __('ui.cash_bank_transfer.from') }}</th>
                    <th>{{ __('ui.cash_bank_transfer.to') }}</th>
                    <th>{{ __('ui.modules.journal_number') }}</th>
                    <th>{{ __('ui.common.reference') }}</th>
                    <th>{{ __('ui.common.notes') }}</th>
                    <th class="text-end">{{ __('ui.cash_bank_transfer.amount') }} (Rp)</th>
                </tr></thead>
                <tbody>
                    @forelse ($transfers as $transfer)
                        <tr>
                            <td class="text-nowrap">{{ $transfer->transfer_date->toDateString() }}</td>
                            <td>{{ $transfer->fromAccount->code }} — {{ $transfer->fromAccount->name }}</td>
                            <td>{{ $transfer->toAccount->code }} — {{ $transfer->toAccount->name }}</td>
                            <td>{{ $transfer->journal->number }}</td>
                            <td>{{ $transfer->reference_number ?: '—' }}</td>
                            <td>{{ $transfer->notes ?: '—' }}</td>
                            <td class="text-end">{{ \App\Support\DisplayNumber::format($transfer->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">{{ __('ui.cash_bank_transfer.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($transfers->hasPages())
            <div class="card-footer">{{ $transfers->links() }}</div>
        @endif
    </div>
@endsection
