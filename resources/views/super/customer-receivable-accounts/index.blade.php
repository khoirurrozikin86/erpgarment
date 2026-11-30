@extends('layouts.admin')
@section('title', __('ui.customer_receivable_account.title'))

@section('content')
    <h4 class="page-title mb-3">{{ __('ui.customer_receivable_account.title') }}</h4>
    @if (session('customer_account_saved'))
        <div class="alert alert-success" role="status">{{ session('customer_account_saved') }}</div>
    @endif
    @if ($errors->any())
        <ul class="alert alert-danger ps-4" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @can('customer-receivable-account.save')
        <form method="POST" action="{{ route('super.customer-receivable-accounts.store') }}" class="card mb-3">
            @csrf
            <div class="card-body">
                <p class="text-muted">{{ __('ui.customer_receivable_account.instructions') }}</p>
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label for="customer_id" class="form-label">{{ __('ui.customer_invoice.customer') }}</label>
                        <select id="customer_id" name="customer_id" class="form-select" required>
                            <option value="">{{ __('ui.modules.select') }}</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}" @selected(old('customer_id', $selected) == $customer->id)>{{ $customer->code }} — {{ $customer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label for="chart_of_account_id" class="form-label">{{ __('ui.customer_receivable_account.account') }}</label>
                        <select id="chart_of_account_id" name="chart_of_account_id" class="form-select">
                            <option value="">{{ __('ui.customer_receivable_account.use_default') }}</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}" @selected(old('chart_of_account_id', $mapping?->chart_of_account_id) == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-auto"><button class="btn btn-primary">{{ __('ui.common.save') }}</button></div>
                </div>
            </div>
        </form>
    @endcan

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>
                    <th>{{ __('ui.customer_invoice.customer') }}</th>
                    <th>{{ __('ui.customer_receivable_account.account') }}</th>
                    @can('customer-receivable-account.save')<th>{{ __('ui.common.actions') }}</th>@endcan
                </tr></thead>
                <tbody>
                    @forelse ($mappings as $record)
                        <tr>
                            <td>{{ $record->customer->code }} — {{ $record->customer->name }}</td>
                            <td>
                                {{ $record->account->code }} — {{ $record->account->name }}
                                @if (!$record->account->is_active)
                                    <span class="badge bg-secondary">{{ __('ui.modules.inactive_status') }}</span>
                                @endif
                            </td>
                            @can('customer-receivable-account.save')
                                <td><a class="btn btn-sm btn-outline-secondary" href="{{ route('super.customer-receivable-accounts.index', ['customer' => $record->customer_id]) }}">{{ __('ui.modules.edit') }}</a></td>
                            @endcan
                        </tr>
                    @empty
                        <tr><td colspan="{{ auth()->user()->can('customer-receivable-account.save') ? 3 : 2 }}" class="text-center text-muted py-4">{{ __('ui.customer_receivable_account.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($mappings->hasPages())
            <div class="card-footer">{{ $mappings->links() }}</div>
        @endif
    </div>
@endsection
