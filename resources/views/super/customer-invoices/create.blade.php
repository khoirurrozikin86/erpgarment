@extends('layouts.admin')
@section('title', __($cashSale ? 'ui.cash_sale.create' : 'ui.customer_invoice.issue'))
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="page-title mb-0">{{ __($cashSale ? 'ui.cash_sale.create' : 'ui.customer_invoice.issue') }}</h4>
        <a class="btn btn-outline-secondary" href="{{ route($cashSale ? 'super.cash-sales.index' : 'super.customer-invoices.index') }}">{{ __('ui.common.back') }}</a>
    </div>

    @if ($errors->any())
        <ul class="alert alert-danger ps-4" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route($cashSale ? 'super.cash-sales.store' : 'super.customer-invoices.store') }}" class="card" id="customer-invoice-form">
        @csrf
        <input type="hidden" name="request_id" value="{{ old('request_id', $requestId) }}">
        <div class="card-body">
            @if ($cashSale)
                <p class="text-muted">{{ __('ui.cash_sale.instructions') }}</p>
            @endif
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label for="customer_id" class="form-label">{{ __('ui.customer_invoice.customer') }}</label>
                    <select name="customer_id" id="customer_id" class="form-select" required>
                        <option value="">{{ __('ui.customer_invoice.choose') }}</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->code }} — {{ $customer->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="goods_sent_note_id" class="form-label">{{ __('ui.customer_invoice.shipment_optional') }}</label>
                    <select name="goods_sent_note_id" id="goods_sent_note_id" class="form-select">
                        <option value="">—</option>
                        @foreach ($shipments as $shipment)
                            <option value="{{ $shipment->id }}" data-customers="{{ $shipment->items->pluck('customer_id')->unique()->implode(',') }}" @selected(old('goods_sent_note_id') == $shipment->id)>{{ $shipment->number }} — {{ $shipment->sent_date?->toDateString() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6">
                    <label for="invoice_date" class="form-label">{{ __('ui.customer_invoice.invoice_date') }}</label>
                    <input type="date" name="invoice_date" id="invoice_date" class="form-control" value="{{ old('invoice_date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required>
                </div>
                @if ($cashSale)
                    <div class="col-sm-6">
                        <label for="cash_bank_account_id" class="form-label">{{ __('ui.customer_invoice.payment_account') }}</label>
                        <select id="cash_bank_account_id" name="cash_bank_account_id" class="form-select" required>
                            <option value="">{{ __('ui.common.choose_account') }}</option>
                            @foreach ($cashAccounts as $account)
                                <option value="{{ $account->id }}" @selected(old('cash_bank_account_id') == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label for="payment_reference" class="form-label">{{ __('ui.common.reference') }}</label>
                        <input id="payment_reference" name="payment_reference" class="form-control" maxlength="150" value="{{ old('payment_reference') }}">
                    </div>
                @else
                    <div class="col-sm-6">
                        <label for="due_date" class="form-label">{{ __('ui.customer_invoice.due_date') }}</label>
                        <input type="date" name="due_date" id="due_date" class="form-control" value="{{ old('due_date') }}" required>
                    </div>
                @endif
            </div>

            <fieldset id="invoice-manual-fields">
            @if ($cashSale && $products->isEmpty())
                <div class="alert alert-info">{{ __('ui.cash_sale.no_products') }}</div>
            @endif
            <div class="table-responsive">
                <table class="table align-middle mb-2">
                    <thead><tr>
                        <th>{{ __($cashSale ? 'ui.common.item_name' : 'ui.common.description_label') }}</th>
                        <th>{{ __('ui.common.quantity') }}</th>
                        <th>{{ __('ui.customer_invoice.unit_price') }} (Rp)</th>
                        <th></th>
                    </tr></thead>
                    <tbody id="invoice-lines">
                        @foreach (collect(old('lines', [[]]))->take(50)->values() as $index => $line)
                            @include('super.customer-invoices.line', ['index' => $index, 'line' => (array) $line])
                        @endforeach
                    </tbody>
                </table>
            </div>
            <button type="button" class="btn btn-outline-primary btn-sm" id="add-invoice-line">{{ __('ui.customer_invoice.add_line') }}</button>
            </fieldset>

            <div id="invoice-shipment-fields" hidden>
                <p class="text-muted">{{ __('ui.customer_invoice.shipment_source') }}</p>
                <p id="invoice-shipment-status" role="status"></p>
                <div class="mb-3" id="invoice-exchange-fields" hidden>
                    <label for="exchange_rate" class="form-label">{{ __('ui.customer_invoice.exchange_rate') }} <span id="invoice-exchange-currency"></span></label>
                    <input type="number" class="form-control" id="exchange_rate" name="exchange_rate"
                        min="0.000001" max="100000000" step="0.000001" value="{{ old('exchange_rate') }}" aria-describedby="invoice-exchange-help" disabled>
                    <div class="form-text" id="invoice-exchange-help"></div>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0" id="invoice-shipment-table" hidden>
                        <thead><tr>
                            <th>{{ __('ui.common.description_label') }}</th>
                            <th>{{ __('ui.common.quantity') }}</th>
                            <th>{{ __('ui.customer_invoice.unit_price') }} <span id="invoice-source-currency"></span></th>
                        </tr></thead>
                        <tbody id="invoice-shipment-lines"></tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end">
            <button type="submit" class="btn btn-primary" id="issue-invoice">{{ __($cashSale ? 'ui.cash_sale.post' : 'ui.customer_invoice.issue') }}</button>
        </div>
    </form>

    <template id="invoice-line-template">
        @include('super.customer-invoices.line', ['index' => 0, 'line' => []])
    </template>
    <script>
        const invoiceLines = document.getElementById('invoice-lines');
        const addInvoiceLine = document.getElementById('add-invoice-line');
        const invoiceLineTemplate = document.getElementById('invoice-line-template');
        const invoiceCustomer = document.getElementById('customer_id');
        const invoiceShipment = document.getElementById('goods_sent_note_id');
        const manualFields = document.getElementById('invoice-manual-fields');
        const shipmentFields = document.getElementById('invoice-shipment-fields');
        const shipmentTable = document.getElementById('invoice-shipment-table');
        const shipmentLines = document.getElementById('invoice-shipment-lines');
        const shipmentStatus = document.getElementById('invoice-shipment-status');
        const issueInvoice = document.getElementById('issue-invoice');
        const exchangeFields = document.getElementById('invoice-exchange-fields');
        const exchangeRate = document.getElementById('exchange_rate');
        const exchangeCurrency = document.getElementById('invoice-exchange-currency');
        const exchangeHelp = document.getElementById('invoice-exchange-help');
        const invoiceDate = document.getElementById('invoice_date');
        const sourceCurrency = document.getElementById('invoice-source-currency');
        const shipmentUrl = @js(route('super.customer-invoices.shipment-lines', ['shipment' => '__SHIPMENT__']));
        let shipmentRequest;
        let rateEdited = exchangeRate.value !== '';

        function updateInvoiceLines() {
            const rows = Array.from(invoiceLines.rows);
            rows.forEach((row, index) => {
                row.querySelectorAll('input[data-field]').forEach(input => {
                    input.name = 'lines[' + index + '][' + input.dataset.field + ']';
                });
                row.querySelector('[data-remove-line]').disabled = rows.length <= 1;
            });
            addInvoiceLine.disabled = rows.length >= 50;
        }

        function updateInvoiceShipments() {
            for (const option of invoiceShipment.options) {
                if (!option.value) continue;
                option.hidden = !option.dataset.customers.split(',').includes(invoiceCustomer.value);
                option.disabled = option.hidden;
                if (option.hidden && option.selected) invoiceShipment.value = '';
            }
            loadInvoiceShipment();
        }

        async function loadInvoiceShipment() {
            shipmentRequest?.abort();
            const shipmentId = invoiceShipment.value;
            manualFields.disabled = manualFields.hidden = Boolean(shipmentId);
            shipmentFields.hidden = !shipmentId;
            issueInvoice.disabled = Boolean(shipmentId);
            exchangeFields.hidden = exchangeRate.disabled = true;
            exchangeRate.required = false;
            shipmentTable.hidden = true;
            shipmentLines.replaceChildren();
            if (!shipmentId) return;

            shipmentStatus.textContent = @json(__('ui.customer_invoice.loading_shipment'));
            shipmentStatus.classList.remove('text-danger');
            shipmentRequest = new AbortController();
            const { signal } = shipmentRequest;
            const url = new URL(shipmentUrl.replace('__SHIPMENT__', shipmentId), window.location.origin);
            url.searchParams.set('customer_id', invoiceCustomer.value);
            if (invoiceDate.value) url.searchParams.set('invoice_date', invoiceDate.value);
            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' }, signal });
                const data = await response.json();
                if (signal.aborted) return;
                if (!response.ok) throw new Error(data.errors?.goods_sent_note_id?.[0] || @json(__('ui.customer_invoice.load_shipment_failed')));
                sourceCurrency.textContent = '(' + data.currency + ')';
                const foreignCurrency = data.currency !== 'IDR';
                exchangeFields.hidden = exchangeRate.disabled = !foreignCurrency;
                exchangeRate.required = foreignCurrency;
                exchangeCurrency.textContent = '(' + data.currency + ' → IDR)';
                if (!rateEdited) exchangeRate.value = data.suggested_rate || '';
                exchangeHelp.textContent = rateEdited
                    ? @json(__('ui.exchange_rates.manual'))
                    : (data.rate_date
                        ? @js(__('ui.exchange_rates.suggested', ['date' => '__DATE__'])).replace('__DATE__', data.rate_date)
                        : @json(__('ui.exchange_rates.no_suggestion')));
                for (const line of data.lines) {
                    const row = shipmentLines.insertRow();
                    for (const value of [line.description, line.quantity, line.unit_price]) {
                        row.insertCell().textContent = value;
                    }
                }
                shipmentStatus.textContent = '';
                shipmentTable.hidden = false;
                issueInvoice.disabled = false;
            } catch (error) {
                if (signal.aborted) return;
                shipmentStatus.textContent = error.message;
                shipmentStatus.classList.add('text-danger');
            }
        }

        addInvoiceLine.addEventListener('click', () => {
            invoiceLines.append(invoiceLineTemplate.content.cloneNode(true));
            updateInvoiceLines();
            invoiceLines.lastElementChild.querySelector('input').focus();
        });
        invoiceLines.addEventListener('click', event => {
            const button = event.target.closest('[data-remove-line]');
            if (!button || invoiceLines.rows.length <= 1) return;
            button.closest('tr').remove();
            updateInvoiceLines();
        });
        invoiceCustomer.addEventListener('change', () => {
            exchangeRate.value = '';
            rateEdited = false;
            updateInvoiceShipments();
        });
        invoiceShipment.addEventListener('change', () => {
            exchangeRate.value = '';
            rateEdited = false;
            loadInvoiceShipment();
        });
        invoiceDate.addEventListener('change', loadInvoiceShipment);
        exchangeRate.addEventListener('input', () => {
            rateEdited = true;
            exchangeHelp.textContent = @json(__('ui.exchange_rates.manual'));
        });
        if (!invoiceLines.rows.length) invoiceLines.append(invoiceLineTemplate.content.cloneNode(true));
        updateInvoiceLines();
        updateInvoiceShipments();
    </script>
@endsection
