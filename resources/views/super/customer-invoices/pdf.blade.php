<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->number }}</title>
    @include('super.documents.partials.compact-pdf-styles')
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #202938; font-size: 11px; }
        .meta { margin: 16px 0; width: 100%; }
        .meta th { text-align: left; width: 135px; }
        .meta th, .meta td { padding: 3px 6px 3px 0; vertical-align: top; }
        .table { border-collapse: collapse; width: 100%; }
        .table th, .table td { border: 1px solid #cfd5df; padding: 6px; }
        .table th { background: #f1f4f8; text-align: left; }
        .table .text-end { text-align: right; }
        .text-nowrap { white-space: nowrap; }
        .fw-semibold { font-weight: bold; }
        .invoice-note { white-space: pre-line; }
        .invoice-header-note { text-align: center; }
    </style>
</head>
<body>
    @include('super.documents.partials.company-pdf-header')

    <div class="header">
        <h1>Invoice</h1>
        <div class="document-no">{{ $invoice->number }}</div>
    </div>

    @if ($company->invoice_header)
        <p class="invoice-note invoice-header-note">{{ $company->invoice_header }}</p>
    @endif

    <table class="meta">
        <tr><th>{{ __('ui.customer_invoice.customer') }}</th><td>{{ $invoice->customer->name }}</td></tr>
        @if ($invoice->customer->address)
            <tr><th>{{ __('ui.common.address') }}</th><td class="invoice-note">{{ $invoice->customer->address }}</td></tr>
        @endif
        <tr><th>{{ __('ui.customer_invoice.invoice_date') }}</th><td>{{ $invoice->invoice_date->format('d/m/Y') }}</td></tr>
        <tr><th>{{ __('ui.customer_invoice.due_date') }}</th><td>{{ $invoice->due_date->format('d/m/Y') }}</td></tr>
        @if ($invoice->shipment)
            <tr><th>{{ __('ui.customer_invoice.shipment') }}</th><td>{{ $invoice->shipment->number }}</td></tr>
        @endif
        @if ($invoice->source_currency)
            <tr>
                <th>{{ __('ui.customer_invoice.exchange_rate') }}</th>
                <td>1 {{ $invoice->source_currency }} = Rp {{ \App\Support\DisplayNumber::format($invoice->exchange_rate, 6) }}</td>
            </tr>
        @endif
    </table>

    @include('super.customer-invoices.items')

    @if ($company->invoice_footer)
        <p class="invoice-note">{{ $company->invoice_footer }}</p>
    @endif
</body>
</html>
