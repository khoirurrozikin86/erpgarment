<table class="table align-middle mb-0">
    <thead><tr>
        <th>{{ __('ui.common.item_code') }}</th>
        <th>{{ __('ui.common.item_name') }}</th>
        <th>{{ __('ui.workflow.color') }}</th>
        <th>{{ __('ui.workflow.size') }}</th>
        <th class="text-end">{{ __('ui.common.quantity') }}</th>
        @if ($invoice->source_currency)
            <th class="text-end">{{ __('ui.customer_invoice.unit_price') }} ({{ $invoice->source_currency }})</th>
        @endif
        <th class="text-end">{{ __('ui.customer_invoice.unit_price') }} (IDR)</th>
        <th class="text-end">{{ __('ui.common.total') }}</th>
    </tr></thead>
    <tbody>
        @foreach ($invoice->lines as $line)
            @php
                $order = $line->shipmentItem?->productionOrder;
                $product = $line->shipmentItem?->product ?? $line->product;
            @endphp
            <tr>
                <td>{{ $product?->code ?: '—' }}</td>
                <td>{{ $product?->name ?: $line->description }}</td>
                <td>{{ $order?->order_color ?: ($product?->color ?: '—') }}</td>
                <td>{{ $order?->order_size ?: ($product?->size ?: '—') }}</td>
                <td class="text-end">{{ \App\Support\DisplayNumber::format($line->quantity, 4) }}</td>
                @if ($invoice->source_currency)
                    <td class="text-end text-nowrap">{{ \App\Support\DisplayNumber::format($line->source_unit_price, 4) }}</td>
                @endif
                <td class="text-end text-nowrap">Rp {{ \App\Support\DisplayNumber::format($line->unit_price, 4) }}</td>
                <td class="text-end text-nowrap">Rp {{ \App\Support\DisplayNumber::format($line->total, 2) }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot><tr>
        <th scope="row" colspan="{{ $invoice->source_currency ? 7 : 6 }}">{{ __('ui.common.total') }}</th>
        <td class="text-end text-nowrap fw-semibold">Rp {{ \App\Support\DisplayNumber::format($invoice->total, 2) }}</td>
    </tr></tfoot>
</table>
