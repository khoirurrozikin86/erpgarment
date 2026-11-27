<table class="table align-middle mb-0">
    <thead><tr>
        <th>{{ __('ui.common.description_label') }}</th>
        <th class="text-end">{{ __('ui.common.quantity') }}</th>
        @if ($invoice->source_currency)
            <th class="text-end">{{ __('ui.customer_invoice.unit_price') }} ({{ $invoice->source_currency }})</th>
        @endif
        <th class="text-end">{{ __('ui.customer_invoice.unit_price') }} (IDR)</th>
        <th class="text-end">{{ __('ui.common.total') }}</th>
    </tr></thead>
    <tbody>
        @foreach ($invoice->lines as $line)
            <tr>
                <td>{{ $line->description }}</td>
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
        <th scope="row" colspan="{{ $invoice->source_currency ? 4 : 3 }}">{{ __('ui.common.total') }}</th>
        <td class="text-end text-nowrap fw-semibold">Rp {{ \App\Support\DisplayNumber::format($invoice->total, 2) }}</td>
    </tr></tfoot>
</table>
