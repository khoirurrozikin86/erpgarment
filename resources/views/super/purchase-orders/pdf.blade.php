<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $purchaseOrder->number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #202938; font-size: 11px; }
        .muted { color: #667085; }
        .meta { width: 100%; margin-bottom: 12px; table-layout: fixed; font-size: 9px; line-height: 1.2; }
        .meta td { padding: 3px 5px 3px 0; vertical-align: top; }
        .meta .label { width: 125px; color: #667085; }
        .section-title { font-size: 12px; font-weight: bold; margin: 16px 0 8px; }
        table.items { border-collapse: collapse; table-layout: fixed; width: 100%; font-size: 9px; }
        .items th, .items td { border: 1px solid #cfd5df; padding: 5px 4px; vertical-align: top; overflow-wrap: break-word; word-wrap: break-word; }
        .items th { background: #f1f4f8; text-align: left; }
        .right { text-align: right; }
        .center { text-align: center; }
        .note { border: 1px solid #cfd5df; min-height: 40px; padding: 8px; white-space: pre-line; }
        .total { font-weight: bold; background: #f1f4f8; }
        .signatures { width: 100%; margin-top: 40px; }
        .signatures td { width: 50%; text-align: center; padding: 8px 18px; }
        .sign-line { border-bottom: 1px solid #475467; height: 55px; margin-bottom: 6px; }
        .footer { margin-top: 20px; border-top: 1px solid #d0d5dd; padding-top: 7px; font-size: 9px; color: #667085; }
    </style>
    @include('super.documents.partials.compact-pdf-styles')
</head>
<body>
    @include('super.documents.partials.company-pdf-header', ['company' => $company, 'companyLogoDataUri' => $companyLogoDataUri])
    <div class="header">
        <h1>{{ __('ui.common.purchase_order') }}</h1>
        <div class="document-no">{{ $purchaseOrder->number }}</div>
    </div>

    <table class="meta">
        <tr><td class="label">{{ __('ui.common.supplier') }}</td><td>{{ $purchaseOrder->supplier?->name ?? 'Supplier dihapus' }}</td><td class="label">{{ __('ppic.pr_reference') }}</td><td>{{ $purchaseOrder->purchaseRequest?->number ?? '—' }}</td></tr>
        <tr><td class="label">{{ __('ui.common.supplier_address') }}</td><td>{{ $purchaseOrder->supplier?->address ?: '—' }}</td><td class="label">{{ __('ui.common.po_date') }}</td><td>{{ $purchaseOrder->order_date?->format('d/m/Y') ?? '—' }}</td></tr>
        <tr><td class="label">{{ __('ui.common.supplier_phone') }}</td><td>{{ $purchaseOrder->supplier?->phone ?: '—' }}</td><td class="label">{{ __('ui.common.expected_arrival') }}</td><td>{{ $purchaseOrder->expected_delivery_at?->format('d/m/Y') ?? '—' }}</td></tr>
        <tr><td class="label">{{ __('ui.workflow.supplier_email') }}</td><td>{{ $purchaseOrder->supplier?->email ?: '—' }}</td><td class="label">{{ __('ui.common.status') }}</td><td>{{ ['draft' => __('ui.workflow.draft'), 'issued' => __('ui.workflow.issued'), 'partially_received' => __('ui.workflow.receive_partial'), 'received' => __('ui.workflow.received_complete'), 'cancelled' => __('ui.common.cancelled')][$purchaseOrder->status] ?? $purchaseOrder->status }}</td></tr>
        <tr><td class="label">{{ __('ui.common.payment_terms') }}</td><td>{{ $purchaseOrder->payment_terms ?: '—' }}</td><td class="label">{{ __('ppic.issued_date') }}</td><td>{{ $purchaseOrder->issued_at?->format('d/m/Y H:i') ?? 'Belum diterbitkan' }}</td></tr>
    </table>

    <table class="items">
        <thead><tr><th class="center" style="width:4%">{{ __('ui.common.no') }}</th><th style="width:12%">{{ __('ui.common.code') }}</th><th style="width:21%">{{ __('ui.common.item_name') }}</th><th style="width:10%">{{ __('ui.workflow.color') }}</th><th style="width:7%">{{ __('ui.workflow.size') }}</th><th class="right" style="width:10%">{{ __('ui.common.quantity') }}</th><th style="width:7%">{{ __('ui.common.unit') }}</th><th class="right" style="width:14%">{{ __('ui.common.unit_price') }}</th><th class="right" style="width:15%">{{ __('ui.common.subtotal') }}</th></tr></thead>
        <tbody>
            @forelse ($purchaseOrder->items as $item)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td>{{ $item->product?->code ?? '—' }}</td>
                    <td>{{ $item->product?->name ?? 'Barang dihapus' }}</td>
                    <td>{{ $item->purchaseRequestItem?->materialRequestItem?->color ?: $item->product?->color ?: '—' }}</td>
                    <td>{{ $item->purchaseRequestItem?->materialRequestItem?->size ?: $item->product?->size ?: '—' }}</td>
                    <td class="right">{{ \App\Support\DisplayNumber::format((float) $item->quantity, 4) }}</td>
                    <td>{{ $item->product?->unit?->symbol ?: $item->product?->unit?->name ?: '—' }}</td>
                    <td class="right">Rp {{ \App\Support\DisplayNumber::format((float) $item->unit_price, 2) }}</td>
                    <td class="right">Rp {{ \App\Support\DisplayNumber::format((float) $item->line_total, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="center">{{ __('ui.common.no_items') }}</td></tr>
            @endforelse
            <tr class="total"><td colspan="8" class="right">{{ __('ui.common.order_total') }}</td><td class="right">Rp {{ \App\Support\DisplayNumber::format((float) $purchaseOrder->total_amount, 2) }}</td></tr>
        </tbody>
    </table>

    @if ($purchaseOrder->notes)
        <div class="section-title">{{ __('ui.common.notes') }}</div>
        <div class="note">{{ $purchaseOrder->notes }}</div>
    @endif

    <table class="signatures">
        @if ($purchaseOrder->approver_name)
            <tr>
                <td colspan="2">
                    {{ __('ppic.approved_by') }}
                    <div class="sign-line">
                        @if ($purchaseOrder->approval_signature)
                            <img src="{{ $purchaseOrder->approval_signature }}" alt="" style="max-width:140px;max-height:42px">
                        @endif
                    </div>
                    <strong>{{ $purchaseOrder->approver_name }}</strong>
                    <div>{{ $purchaseOrder->approved_at?->format('d/m/Y H:i') }}</div>
                </td>
            </tr>
        @endif
        <tr><td>{{ __('ui.common.supplier') }}<div class="sign-line"></div>{{ $purchaseOrder->supplier?->name ?? '—' }}</td><td>{{ __('ui.common.prepared_by') }}<div class="sign-line"></div>{{ $purchaseOrder->creator?->name ?? '—' }}</td></tr>
    </table>
    <div class="footer">PO {{ $purchaseOrder->number }} · Dicetak pada {{ now()->format('d/m/Y H:i') }}.</div>
</body>
</html>
