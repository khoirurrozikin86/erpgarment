<div class="card mt-3" id="receipts">
    <div class="card-header">
        <h5 class="mb-0">{{ __('ui.customer_invoice.receipts') }}</h5>
    </div>
    <div class="card-body">
        @if (session('receipt_saved'))
            <div class="alert alert-success" role="status">{{ session('receipt_saved') }}</div>
        @endif
        @if ($errors->any())
            <ul class="alert alert-danger ps-4" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <div class="d-flex flex-wrap gap-4">
            <div>{{ __('ui.customer_invoice.received_amount') }} <strong class="ms-1">Rp {{ \App\Support\DisplayNumber::format($paid, 2) }}</strong></div>
            @if ($applied > 0)
                <div>{{ __('ui.customer_advance.amount_applied') }} <strong class="ms-1">Rp {{ \App\Support\DisplayNumber::format($applied, 2) }}</strong></div>
            @endif
            <div>{{ __('ui.customer_invoice.outstanding') }} <strong class="ms-1">Rp {{ \App\Support\DisplayNumber::format($outstanding, 2) }}</strong></div>
        </div>

        @can('customer-invoice.receive')
            @if ($outstanding > 0 && $accounts->isNotEmpty())
                <form method="POST" action="{{ route('super.customer-invoices.receipts.store', $invoice) }}" class="row g-3 align-items-end mt-2">
                    @csrf
                    <input type="hidden" name="request_id" value="{{ old('request_id', $requestId) }}">
                    <div class="col-md-4">
                        <label for="cash_bank_account_id" class="form-label">{{ __('ui.customer_invoice.payment_account') }}</label>
                        <select name="cash_bank_account_id" id="cash_bank_account_id" class="form-select" required>
                            <option value="">{{ __('ui.modules.select') }}</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}" @selected(old('cash_bank_account_id') == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6 col-md-auto">
                        <label for="payment_date" class="form-label">{{ __('ui.customer_invoice.payment_date') }}</label>
                        <input type="date" id="payment_date" name="payment_date" class="form-control"
                            min="{{ $invoice->invoice_date->toDateString() }}" max="{{ today()->toDateString() }}"
                            value="{{ old('payment_date', today()->toDateString()) }}" required>
                    </div>
                    <div class="col-sm-6 col-md-auto">
                        <label for="amount" class="form-label">{{ __('ui.customer_invoice.received_amount') }} (Rp)</label>
                        <input type="number" id="amount" name="amount" class="form-control" min="0.01" step="0.01"
                            max="{{ number_format($outstanding, 2, '.', '') }}" value="{{ old('amount') }}" required>
                    </div>
                    <div class="col-sm-6 col-md">
                        <label for="reference_number" class="form-label">{{ __('ui.common.reference') }}</label>
                        <input type="text" id="reference_number" name="reference_number" maxlength="150" class="form-control" value="{{ old('reference_number') }}">
                    </div>
                    <div class="col-sm-auto">
                        <button type="submit" class="btn btn-primary">{{ __('ui.customer_invoice.record_receipt') }}</button>
                    </div>
                </form>
            @elseif ($outstanding > 0)
                <p class="text-muted mt-3 mb-0">{{ __('ui.customer_invoice.payment_invalid_account') }}</p>
            @endif
        @endcan
    </div>
    @if ($invoice->receipts->isNotEmpty())
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>
                    <th scope="col">{{ __('ui.customer_invoice.payment_date') }}</th>
                    <th scope="col">{{ __('ui.customer_invoice.payment_account') }}</th>
                    <th scope="col">{{ __('ui.common.reference') }}</th>
                    <th scope="col" class="text-end">{{ __('ui.customer_invoice.received_amount') }} (Rp)</th>
                </tr></thead>
                <tbody>
                    @foreach ($invoice->receipts as $receipt)
                        <tr>
                            <td>{{ $receipt->payment_date->toDateString() }}</td>
                            <td>{{ $receipt->account->name }}</td>
                            <td>{{ $receipt->reference_number ?: '—' }}</td>
                            <td class="text-end text-nowrap">{{ \App\Support\DisplayNumber::format($receipt->amount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
