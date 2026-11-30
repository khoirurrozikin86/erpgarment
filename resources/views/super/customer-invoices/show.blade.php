@extends('layouts.admin')
@section('title', $invoice->number)
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="page-title mb-0">{{ __('ui.customer_invoice.title') }} {{ $invoice->number }}</h4>
        <div class="d-flex flex-wrap gap-2">
            @if (auth()->user()->can('outgoing-tax-invoice.view') && auth()->user()->can('outgoing-tax-invoice.create'))
                <a class="btn btn-outline-primary" href="{{ route('super.outgoing-tax-invoices.index', ['invoice' => $invoice->id]) }}">{{ __('ui.outgoing_tax_invoice.title') }}</a>
            @endif
            <a class="btn btn-outline-primary" href="{{ route('super.customer-invoices.pdf', $invoice) }}" target="_blank" rel="noopener">{{ __('ui.modules.view_pdf') }}</a>
            <a class="btn btn-outline-secondary" href="{{ route($invoice->is_cash_sale ? 'super.cash-sales.index' : 'super.customer-invoices.index') }}">{{ __('ui.common.back') }}</a>
        </div>
    </div>
    <div class="card mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-4">{{ __('ui.customer_invoice.customer') }}</dt><dd class="col-sm-8">{{ $invoice->customer->name }}</dd>
                <dt class="col-sm-4">{{ __('ui.customer_invoice.invoice_date') }}</dt><dd class="col-sm-8">{{ $invoice->invoice_date->toDateString() }}</dd>
                <dt class="col-sm-4">{{ __('ui.customer_invoice.due_date') }}</dt><dd class="col-sm-8">{{ $invoice->due_date->toDateString() }}</dd>
                <dt class="col-sm-4">{{ __('ui.customer_invoice.shipment') }}</dt><dd class="col-sm-8">{{ $invoice->shipment?->number ?? '—' }}</dd>
                <dt class="col-sm-4">{{ __('ui.modules.journal_number') }}</dt><dd class="col-sm-8">{{ $invoice->journal->number }}</dd>
                @if ($invoice->source_currency)
                    <dt class="col-sm-4">{{ __('ui.customer_invoice.exchange_rate') }}</dt>
                    <dd class="col-sm-8">1 {{ $invoice->source_currency }} = Rp {{ \App\Support\DisplayNumber::format($invoice->exchange_rate, 6) }}</dd>
                @endif
            </dl>
        </div>
        <div class="table-responsive">
            @include('super.customer-invoices.items')
        </div>
    </div>
    @include('super.customer-invoices.receipts')
    @include('super.customer-invoices.advance')
@endsection
