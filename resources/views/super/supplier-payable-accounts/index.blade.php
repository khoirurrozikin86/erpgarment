@extends('layouts.admin')
@section('title', __('ui.supplier_payable_account.title'))

@section('content')
    <h4 class="page-title mb-3">{{ __('ui.supplier_payable_account.title') }}</h4>
    @if (session('supplier_account_saved'))
        <div class="alert alert-success" role="status">{{ session('supplier_account_saved') }}</div>
    @endif
    @if ($errors->any())
        <ul class="alert alert-danger ps-4" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @can('supplier-payable-account.save')
        <form method="POST" action="{{ route('super.supplier-payable-accounts.store') }}" class="card mb-3">
            @csrf
            <div class="card-body">
                <p class="text-muted">{{ __('ui.supplier_payable_account.instructions') }}</p>
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label for="supplier_id" class="form-label">{{ __('ui.common.supplier') }}</label>
                        <select id="supplier_id" name="supplier_id" class="form-select" required>
                            <option value="">{{ __('ui.modules.select') }}</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected(old('supplier_id', $selected) == $supplier->id)>{{ $supplier->code }} — {{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label for="chart_of_account_id" class="form-label">{{ __('ui.supplier_payable_account.account') }}</label>
                        <select id="chart_of_account_id" name="chart_of_account_id" class="form-select">
                            <option value="">{{ __('ui.supplier_payable_account.use_default') }}</option>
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
                    <th>{{ __('ui.common.supplier') }}</th>
                    <th>{{ __('ui.supplier_payable_account.account') }}</th>
                    @can('supplier-payable-account.save')<th>{{ __('ui.common.actions') }}</th>@endcan
                </tr></thead>
                <tbody>
                    @forelse ($mappings as $record)
                        <tr>
                            <td>{{ $record->supplier->code }} — {{ $record->supplier->name }}</td>
                            <td>
                                {{ $record->account->code }} — {{ $record->account->name }}
                                @if (!$record->account->is_active)
                                    <span class="badge bg-secondary">{{ __('ui.modules.inactive_status') }}</span>
                                @endif
                            </td>
                            @can('supplier-payable-account.save')
                                <td><a class="btn btn-sm btn-outline-secondary" href="{{ route('super.supplier-payable-accounts.index', ['supplier' => $record->supplier_id]) }}">{{ __('ui.modules.edit') }}</a></td>
                            @endcan
                        </tr>
                    @empty
                        <tr><td colspan="{{ auth()->user()->can('supplier-payable-account.save') ? 3 : 2 }}" class="text-center text-muted py-4">{{ __('ui.supplier_payable_account.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($mappings->hasPages())
            <div class="card-footer">{{ $mappings->links() }}</div>
        @endif
    </div>
@endsection
