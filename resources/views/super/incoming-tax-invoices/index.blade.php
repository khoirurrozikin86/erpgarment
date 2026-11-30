@extends('layouts.admin')
@section('title', __('ui.incoming_tax_invoice.title'))

@section('content')
    <h4 class="page-title mb-3">{{ __('ui.incoming_tax_invoice.title') }}</h4>
    @if (session('tax_invoice_saved'))
        <div class="alert alert-success" role="status">{{ session('tax_invoice_saved') }}</div>
    @endif
    @if ($errors->any())
        <ul class="alert alert-danger ps-4" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @can('incoming-tax-invoice.create')
        @if ($receipts->isEmpty())
            <div class="alert alert-info">{{ __('ui.incoming_tax_invoice.missing_receipts') }}</div>
        @else
            <form method="POST" action="{{ route('super.incoming-tax-invoices.store') }}" class="card mb-3">
                @csrf
                <div class="card-body">
                    <p class="text-muted">{{ __('ui.incoming_tax_invoice.instructions') }}</p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="goods_receipt_id" class="form-label">{{ __('ui.common.goods_receipt') }}</label>
                            <select name="goods_receipt_id" id="goods_receipt_id" class="form-select" required>
                                <option value="">{{ __('ui.modules.select') }}</option>
                                @foreach ($receipts as $receipt)
                                    <option value="{{ $receipt->id }}" @selected(old('goods_receipt_id', $selectedReceipt) == $receipt->id)>{{ $receipt->number }} — {{ $receipt->supplier->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="number" class="form-label">{{ __('ui.incoming_tax_invoice.number') }}</label>
                            <input name="number" id="number" class="form-control" maxlength="100" value="{{ old('number') }}" required>
                        </div>
                        <div class="col-sm-4">
                            <label for="tax_date" class="form-label">{{ __('ui.incoming_tax_invoice.date') }}</label>
                            <input type="date" name="tax_date" id="tax_date" class="form-control"
                                value="{{ old('tax_date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required>
                        </div>
                        @foreach (['tax_base', 'tax_amount'] as $field)
                            <div class="col-sm-4">
                                <label for="{{ $field }}" class="form-label">{{ __('ui.incoming_tax_invoice.' . $field) }} (Rp)</label>
                                <input type="number" name="{{ $field }}" id="{{ $field }}" class="form-control" min="0" step="0.01"
                                    max="50000000000000" value="{{ old($field) }}" required>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="card-footer text-end"><button class="btn btn-primary">{{ __('ui.common.save') }}</button></div>
            </form>
        @endif
    @endcan

    <div class="card">
        <form method="GET" action="{{ route('super.incoming-tax-invoices.index') }}" class="card-header d-flex flex-wrap align-items-end gap-2">
            <div>
                <label for="from_date" class="form-label">{{ __('ui.common.from_date') }}</label>
                <input type="date" name="from_date" id="from_date" class="form-control form-control-sm" value="{{ $fromDate }}">
            </div>
            <div>
                <label for="to_date" class="form-label">{{ __('ui.common.to_date') }}</label>
                <input type="date" name="to_date" id="to_date" class="form-control form-control-sm" value="{{ $toDate }}">
            </div>
            <button class="btn btn-outline-secondary btn-sm">{{ __('ui.common.show') }}</button>
        </form>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>
                    <th>{{ __('ui.incoming_tax_invoice.number') }}</th>
                    <th>{{ __('ui.incoming_tax_invoice.date') }}</th>
                    <th>{{ __('ui.common.goods_receipt') }}</th>
                    <th>{{ __('ui.common.supplier') }}</th>
                    <th class="text-end">{{ __('ui.incoming_tax_invoice.tax_base') }} (Rp)</th>
                    <th class="text-end">{{ __('ui.incoming_tax_invoice.tax_amount') }} (Rp)</th>
                </tr></thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <td>{{ $record->number }}</td>
                            <td class="text-nowrap">{{ $record->tax_date->toDateString() }}</td>
                            <td>{{ $record->receipt->number }}</td>
                            <td>{{ $record->supplier->name }}</td>
                            <td class="text-end">{{ \App\Support\DisplayNumber::format($record->tax_base, 2) }}</td>
                            <td class="text-end">{{ \App\Support\DisplayNumber::format($record->tax_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">{{ __('ui.incoming_tax_invoice.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($records->hasPages())
            <div class="card-footer">{{ $records->links() }}</div>
        @endif
    </div>
@endsection
