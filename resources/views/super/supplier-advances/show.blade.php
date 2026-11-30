@extends('layouts.admin')
@section('title', __('ui.supplier_advance.title').' #'.$advance->id)

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="page-title mb-0">{{ __('ui.supplier_advance.title') }} #{{ $advance->id }}</h4>
        <a class="btn btn-outline-secondary" href="{{ route('super.supplier-advances.index') }}">{{ __('ui.common.back') }}</a>
    </div>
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
    <div class="card mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-4">{{ __('ui.common.supplier') }}</dt><dd class="col-sm-8">{{ $advance->supplier->name }}</dd>
                <dt class="col-sm-4">{{ __('ui.common.date') }}</dt><dd class="col-sm-8">{{ $advance->paid_date->toDateString() }}</dd>
                <dt class="col-sm-4">{{ __('ui.supplier_advance.amount_paid') }}</dt><dd class="col-sm-8">Rp {{ \App\Support\DisplayNumber::format($advance->amount, 2) }}</dd>
                <dt class="col-sm-4">{{ __('ui.supplier_advance.remaining') }}</dt><dd class="col-sm-8">Rp {{ \App\Support\DisplayNumber::format($remaining, 2) }}</dd>
            </dl>
            @can('supplier-advance.allocate')
                @if ($receipts->isNotEmpty())
                    <form method="POST" action="{{ route('super.supplier-advances.allocate', $advance) }}" class="row align-items-end g-3 mt-2">
                        @csrf
                        <input type="hidden" name="request_id" value="{{ old('request_id', $requestId) }}">
                        <div class="col-md-5">
                            <label class="form-label" for="goods_receipt_id">{{ __('ui.common.goods_receipt') }}</label>
                            <select class="form-select" id="goods_receipt_id" name="goods_receipt_id" required>
                                <option value="">{{ __('ui.modules.select') }}</option>
                                @foreach ($receipts as $receipt)
                                    <option value="{{ $receipt->id }}" @selected(old('goods_receipt_id') == $receipt->id)>
                                        {{ $receipt->number }} · Rp {{ \App\Support\DisplayNumber::format($receipt->remaining, 2) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-auto">
                            <label class="form-label" for="allocated_date">{{ __('ui.supplier_advance.allocated_date') }}</label>
                            <input type="date" class="form-control" name="allocated_date" id="allocated_date" min="{{ $advance->paid_date->toDateString() }}"
                                max="{{ today()->toDateString() }}" value="{{ old('allocated_date', today()->toDateString()) }}" required>
                        </div>
                        <div class="col-sm-auto">
                            <label class="form-label" for="amount">{{ __('ui.supplier_advance.amount_applied') }} (Rp)</label>
                            <input type="number" class="form-control" name="amount" id="amount" value="{{ old('amount') }}"
                                min="0.01" max="{{ number_format($remaining, 2, '.', '') }}" step="0.01" required>
                        </div>
                        <div class="col-sm-auto"><button class="btn btn-primary">{{ __('ui.supplier_advance.apply') }}</button></div>
                    </form>
                @elseif ($remaining > 0)
                    <div class="text-muted mt-3">{{ __('ui.supplier_advance.no_receipts') }}</div>
                @endif
            @endcan
        </div>
    </div>
    @if ($advance->allocations->isNotEmpty())
        <div class="card table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>
                    <th>{{ __('ui.common.goods_receipt') }}</th>
                    <th>{{ __('ui.supplier_advance.allocated_date') }}</th>
                    <th class="text-end">{{ __('ui.supplier_advance.amount_applied') }} (Rp)</th>
                </tr></thead>
                <tbody>
                    @foreach ($advance->allocations as $allocation)
                        <tr>
                            <td>{{ $allocation->receipt->number }}</td>
                            <td>{{ $allocation->allocated_date->toDateString() }}</td>
                            <td class="text-end">{{ \App\Support\DisplayNumber::format($allocation->amount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
