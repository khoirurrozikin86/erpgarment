@extends('layouts.admin')
@section('title', $document->number)
@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h4 class="page-title mb-0">{{ __('ui.opening_documents.' . $kind) }} · {{ $document->number }}</h4>
        <a href="{{ route('super.opening-documents.index', $kind) }}" class="btn btn-outline-secondary">{{ __('ui.common.back') }}</a>
    </div>
    @include('super.opening-documents.feedback')
    <div class="card mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-4">{{ __('ui.opening_documents.party') }}</dt><dd class="col-sm-8">{{ ($document->customer ?? $document->supplier)->name }}</dd>
                <dt class="col-sm-4">{{ __('ui.customer_invoice.invoice_date') }}</dt><dd class="col-sm-8">{{ $document->invoice_date->toDateString() }}</dd>
                <dt class="col-sm-4">{{ __('ui.customer_invoice.due_date') }}</dt><dd class="col-sm-8">{{ $document->due_date->toDateString() }}</dd>
                <dt class="col-sm-4">{{ __('ui.opening_documents.amount') }}</dt><dd class="col-sm-8">Rp {{ \App\Support\DisplayNumber::format($document->amount, 2) }}</dd>
                <dt class="col-sm-4">{{ __('ui.customer_invoice.outstanding') }}</dt><dd class="col-sm-8">Rp {{ \App\Support\DisplayNumber::format($outstanding, 2) }}</dd>
            </dl>
            @if ($outstanding > 0 && $accounts->isNotEmpty())
                <form method="POST" action="{{ route('super.opening-documents.pay', [$kind, $document->id]) }}" class="row g-3 mt-1 align-items-end">
                    @csrf
                    <input type="hidden" name="request_id" value="{{ old('request_id', $requestId) }}">
                    <div class="col-md-4">
                        <label for="cash_bank_account_id" class="form-label">{{ __('ui.customer_invoice.payment_account') }}</label>
                        <select class="form-select" name="cash_bank_account_id" id="cash_bank_account_id" required>
                            <option value="">{{ __('ui.modules.select') }}</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}" @selected(old('cash_bank_account_id') == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-auto">
                        <label for="payment_date" class="form-label">{{ __('ui.customer_invoice.payment_date') }}</label>
                        <input class="form-control" type="date" name="payment_date" id="payment_date" min="{{ $document->journalLine->journalEntry->journal_date->copy()->addDay()->toDateString() }}" max="{{ today()->toDateString() }}" value="{{ old('payment_date', today()->toDateString()) }}" required>
                    </div>
                    <div class="col-sm-auto">
                        <label for="amount" class="form-label">{{ __('ui.opening_documents.payment_amount') }} (Rp)</label>
                        <input class="form-control" type="number" name="amount" id="amount" min="0.01" step="0.01" max="{{ number_format($outstanding, 2, '.', '') }}" value="{{ old('amount') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label for="reference_number" class="form-label">{{ __('ui.common.reference') }}</label>
                        <input class="form-control" name="reference_number" id="reference_number" maxlength="150" value="{{ old('reference_number') }}">
                    </div>
                    <div class="col-auto"><button class="btn btn-primary">{{ __('ui.modules.record_payment') }}</button></div>
                </form>
            @elseif ($outstanding > 0 && $canPay)
                <p class="text-muted mt-3 mb-0">{{ __('ui.opening_documents.invalid_cash_account') }}</p>
            @endif
        </div>
    </div>
    @if ($document->payments->isNotEmpty())
        <div class="card table-responsive">
            <table class="table align-middle mb-0">
                <caption class="caption-top px-3">{{ __('ui.modules.payment_history') }}</caption>
                <thead><tr>
                    <th>{{ __('ui.customer_invoice.payment_date') }}</th>
                    <th>{{ __('ui.customer_invoice.payment_account') }}</th>
                    <th>{{ __('ui.common.reference') }}</th>
                    <th class="text-end">{{ __('ui.opening_documents.payment_amount') }} (Rp)</th>
                </tr></thead>
                <tbody>
                    @foreach ($document->payments as $payment)
                        <tr>
                            <td>{{ $payment->payment_date->toDateString() }}</td>
                            <td>{{ $payment->account->name }}</td>
                            <td>{{ $payment->reference_number ?: '—' }}</td>
                            <td class="text-end">{{ \App\Support\DisplayNumber::format($payment->amount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
