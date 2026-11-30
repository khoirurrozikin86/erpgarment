@if ($availableAdvances->isNotEmpty() || $invoice->advanceAllocations->isNotEmpty())
    <div class="card mt-3">
        <div class="card-header"><h5 class="mb-0">{{ __('ui.customer_advance.title') }}</h5></div>
        @if ($availableAdvances->isNotEmpty())
            <form method="POST" action="{{ route('super.customer-invoices.advances.store', $invoice) }}" class="card-body">
                @csrf
                <input type="hidden" name="request_id" value="{{ old('request_id', $requestId) }}">
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label for="customer_advance_id" class="form-label">{{ __('ui.customer_advance.remaining') }}</label>
                        <select id="customer_advance_id" name="customer_advance_id" class="form-select" required>
                            <option value="">{{ __('ui.modules.select') }}</option>
                            @foreach ($availableAdvances as $advance)
                                <option value="{{ $advance->id }}" @selected(old('customer_advance_id') == $advance->id)>
                                    #{{ $advance->id }} · {{ $advance->received_date->toDateString() }} · Rp {{ \App\Support\DisplayNumber::format($advance->amount - ($advance->applied ?? 0), 2) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-auto">
                        <label for="allocated_date" class="form-label">{{ __('ui.customer_advance.allocated_date') }}</label>
                        <input type="date" id="allocated_date" name="allocated_date" class="form-control"
                            value="{{ old('allocated_date', today()->toDateString()) }}" min="{{ $invoice->invoice_date->toDateString() }}" max="{{ today()->toDateString() }}" required>
                    </div>
                    <div class="col-sm-auto">
                        <label for="advance_amount" class="form-label">{{ __('ui.customer_advance.amount_applied') }} (Rp)</label>
                        <input type="number" id="advance_amount" name="amount" class="form-control"
                            value="{{ old('customer_advance_id') ? old('amount') : '' }}" min="0.01" max="{{ number_format($outstanding, 2, '.', '') }}" step="0.01" required>
                    </div>
                    <div class="col-sm-auto"><button class="btn btn-primary">{{ __('ui.customer_advance.apply') }}</button></div>
                </div>
            </form>
        @endif
        @if ($invoice->advanceAllocations->isNotEmpty())
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr>
                        <th>{{ __('ui.common.reference') }}</th>
                        <th>{{ __('ui.customer_advance.allocated_date') }}</th>
                        <th class="text-end">{{ __('ui.customer_advance.amount_applied') }} (Rp)</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($invoice->advanceAllocations as $allocation)
                            <tr>
                                <td>#{{ $allocation->advance->id }} {{ $allocation->advance->reference_number }}</td>
                                <td>{{ $allocation->allocated_date->toDateString() }}</td>
                                <td class="text-end">{{ \App\Support\DisplayNumber::format($allocation->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endif
