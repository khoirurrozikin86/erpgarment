@extends('layouts.admin')
@section('title', __($cashSale ? 'ui.cash_sale.title' : 'ui.customer_invoice.receivables'))
@section('content')
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <h4 class="page-title mb-0">{{ __($cashSale ? 'ui.cash_sale.title' : 'ui.customer_invoice.receivables') }}</h4>
        @if ($cashSale && auth()->user()->can('customer-invoice.issue') && auth()->user()->can('customer-invoice.receive'))
            <a href="{{ route('super.cash-sales.create') }}" class="btn btn-primary">{{ __('ui.cash_sale.create') }}</a>
        @elseif (!$cashSale && auth()->user()->can('customer-invoice.issue'))
            <a href="{{ route('super.customer-invoices.create') }}" class="btn btn-primary">{{ __('ui.customer_invoice.issue') }}</a>
        @endif
    </div>
    @if (!$cashSale && auth()->user()->can('opening-balance.post'))
        <a href="{{ route('super.opening-documents.index', 'receivable') }}" class="btn btn-outline-primary btn-sm mb-3">{{ __('ui.opening_documents.receivable') }}</a>
    @endif
    <form method="GET" action="{{ route($cashSale ? 'super.cash-sales.index' : 'super.customer-invoices.index') }}" class="card mb-3">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="customer_id" class="form-label">{{ __('ui.customer_invoice.customer') }}</label>
                    <select id="customer_id" name="customer_id" class="form-select">
                        <option value="">{{ __('ui.customer_invoice.all_customers') }}</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected($customerId == $customer->id)>{{ $customer->code }} — {{ $customer->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-auto">
                    <label for="as_of" class="form-label">{{ __('ui.customer_invoice.as_of') }}</label>
                    <input type="date" id="as_of" name="as_of" class="form-control" value="{{ $asOf }}" required>
                </div>
                <div class="col-sm-auto"><button class="btn btn-primary">{{ __('ui.common.show') }}</button></div>
            </div>
            @if ($errors->any())
                <div class="text-danger mt-2" role="alert">{{ $errors->first() }}</div>
            @endif
        </div>
    </form>
    <div class="card">
        <div class="card-header">
            {{ __($cashSale ? 'ui.cash_sale.total' : 'ui.customer_invoice.outstanding') }}
            <strong class="ms-2">Rp {{ \App\Support\DisplayNumber::format($balance, 2) }}</strong>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>
                    <th>{{ __('ui.customer_invoice.number') }}</th>
                    <th>{{ __('ui.customer_invoice.customer') }}</th>
                    <th>{{ __('ui.customer_invoice.invoice_date') }}</th>
                    @unless ($cashSale)
                        <th>{{ __('ui.customer_invoice.due_date') }}</th>
                    @endunless
                    <th>{{ __('ui.common.status') }}</th>
                    <th class="text-end">{{ __('ui.customer_invoice.received_amount') }}</th>
                    @unless ($cashSale)
                        <th class="text-end">{{ __('ui.customer_advance.amount_applied') }}</th>
                        <th class="text-end">{{ __('ui.customer_invoice.outstanding') }}</th>
                    @endunless
                </tr></thead>
                <tbody>
                @forelse ($invoices as $invoice)
                    @php
                        $settledAmount = ($invoice->paid ?? 0) + ($invoice->advance_paid ?? 0);
                        $remaining = round($invoice->total - $settledAmount, 2);
                        $settled = $remaining <= 0;
                        $overdue = !$settled && $invoice->due_date->toDateString() < $asOf;
                        $status = $settled ? 'ui.modules.paid_status' : ($settledAmount > 0 ? 'ui.modules.partial_status' : 'ui.customer_invoice.unpaid');
                    @endphp
                    <tr>
                        <td><a href="{{ route('super.customer-invoices.show', $invoice) }}">{{ $invoice->number }}</a></td>
                        <td>{{ $invoice->customer->name }}</td>
                        <td>{{ $invoice->invoice_date->toDateString() }}</td>
                        @unless ($cashSale)
                            <td>{{ $invoice->due_date->toDateString() }}</td>
                        @endunless
                        <td>
                            <span @class(['badge', 'bg-success' => $settled, 'bg-secondary' => !$settled])>{{ __($status) }}</span>
                            @if ($overdue)
                                <span class="badge bg-danger">{{ __('ui.customer_invoice.overdue') }}</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">Rp {{ \App\Support\DisplayNumber::format($invoice->paid, 2) }}</td>
                        @unless ($cashSale)
                            <td class="text-end text-nowrap">Rp {{ \App\Support\DisplayNumber::format($invoice->advance_paid, 2) }}</td>
                            <td class="text-end text-nowrap">Rp {{ \App\Support\DisplayNumber::format($remaining, 2) }}</td>
                        @endunless
                    </tr>
                @empty
                    <tr><td colspan="{{ $cashSale ? 5 : 8 }}" class="text-center text-muted py-4">{{ __('ui.customer_invoice.empty') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($invoices->hasPages())
            <div class="card-footer">{{ $invoices->links() }}</div>
        @endif
    </div>
@endsection
