@extends('layouts.admin')
@section('title', __('ui.supplier_advance.title'))

@section('content')
    <h4 class="page-title mb-3">{{ __('ui.supplier_advance.title') }}</h4>
    @can('opening-balance.post')
        <a href="{{ route('super.opening-advances.index', 'purchase') }}" class="btn btn-outline-primary btn-sm mb-3">{{ __('ui.opening_advance.purchase') }}</a>
    @endcan
    @if (session('advance_saved'))
        <div class="alert alert-success" role="status">{{ session('advance_saved') }}</div>
    @endif
    @if ($errors->any())
        <ul class="alert alert-danger ps-4" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif
    @can('supplier-advance.pay')
        <form method="POST" action="{{ route('super.supplier-advances.store') }}" class="card mb-3">
            @csrf
            <input type="hidden" name="request_id" value="{{ old('request_id', $requestId) }}">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="supplier_id" class="form-label">{{ __('ui.common.supplier') }}</label>
                        <select id="supplier_id" name="supplier_id" class="form-select" required>
                            <option value="">{{ __('ui.modules.select') }}</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->code }} — {{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="cash_bank_account_id" class="form-label">{{ __('ui.customer_invoice.payment_account') }}</label>
                        <select id="cash_bank_account_id" name="cash_bank_account_id" class="form-select" required>
                            <option value="">{{ __('ui.modules.select') }}</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}" @selected(old('cash_bank_account_id') == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-auto">
                        <label for="paid_date" class="form-label">{{ __('ui.customer_invoice.payment_date') }}</label>
                        <input type="date" id="paid_date" name="paid_date" class="form-control"
                            value="{{ old('paid_date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required>
                    </div>
                    <div class="col-md-auto">
                        <label for="amount" class="form-label">{{ __('ui.supplier_advance.amount_paid') }} (Rp)</label>
                        <input type="number" id="amount" name="amount" class="form-control" value="{{ old('amount') }}" min="0.01" step="0.01" required>
                    </div>
                    <div class="col-md-4">
                        <label for="reference_number" class="form-label">{{ __('ui.common.reference') }}</label>
                        <input id="reference_number" name="reference_number" class="form-control" value="{{ old('reference_number') }}" maxlength="150">
                    </div>
                    <div class="col-md-auto">
                        <button class="btn btn-primary">{{ __('ui.supplier_advance.record') }}</button>
                    </div>
                </div>
            </div>
        </form>
    @endcan

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>
                    <th>{{ __('ui.common.number') }}</th>
                    <th>{{ __('ui.common.supplier') }}</th>
                    <th>{{ __('ui.customer_invoice.payment_date') }}</th>
                    <th>{{ __('ui.common.reference') }}</th>
                    <th class="text-end">{{ __('ui.supplier_advance.amount_paid') }} (Rp)</th>
                    <th class="text-end">{{ __('ui.supplier_advance.remaining') }} (Rp)</th>
                </tr></thead>
                <tbody>
                    @forelse ($advances as $advance)
                        <tr>
                            <td><a href="{{ route('super.supplier-advances.show', $advance) }}">#{{ $advance->id }}</a> @if ($advance->opening_journal_line_id)<span class="badge bg-secondary">{{ __('ui.opening_advance.badge') }}</span>@endif</td>
                            <td>{{ $advance->supplier->name }}</td>
                            <td>{{ $advance->paid_date->toDateString() }}</td>
                            <td>{{ $advance->reference_number ?: '—' }}</td>
                            <td class="text-end">{{ \App\Support\DisplayNumber::format($advance->amount, 2) }}</td>
                            <td class="text-end">{{ \App\Support\DisplayNumber::format(round($advance->amount - ($advance->applied ?? 0), 2), 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">{{ __('ui.supplier_advance.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($advances->hasPages())
            <div class="card-footer">{{ $advances->links() }}</div>
        @endif
    </div>
@endsection
