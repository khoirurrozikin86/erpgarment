@extends('layouts.admin')
@section('title', __('ui.opening_documents.' . $kind))
@section('content')
    <h4 class="page-title mb-3">{{ __('ui.opening_documents.' . $kind) }}</h4>
    @include('super.opening-documents.feedback')

    <div class="card mb-3">
        <div class="card-body">
            <p class="text-muted">{{ __('ui.opening_documents.instructions', ['account' => $kind === 'receivable' ? '1130' : '2110']) }}</p>
            <div class="d-flex flex-wrap gap-4">
                <div>{{ __('ui.opening_documents.control') }} <strong>Rp {{ \App\Support\DisplayNumber::format($control, 2) }}</strong></div>
                <div>{{ __('ui.opening_documents.unallocated') }} <strong>Rp {{ \App\Support\DisplayNumber::format($unallocated, 2) }}</strong></div>
            </div>
            @if ($control <= 0)
                <p class="mt-3 mb-0">{{ __('ui.opening_documents.missing_control') }} <a href="{{ route('super.opening-balance.index') }}">{{ __('ui.opening_balance.title') }}</a></p>
            @elseif ($unallocated > 0 && $parties->isNotEmpty())
                <form method="POST" action="{{ route('super.opening-documents.store', $kind) }}" class="row g-3 mt-1 align-items-end">
                    @csrf
                    <div class="col-md-4">
                        <label for="party_id" class="form-label">{{ __('ui.opening_documents.party') }}</label>
                        <select class="form-select" name="party_id" id="party_id" required>
                            <option value="">{{ __('ui.modules.select') }}</option>
                            @foreach ($parties as $party)
                                <option value="{{ $party->id }}" @selected(old('party_id') == $party->id)>{{ $party->code }} — {{ $party->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="number" class="form-label">{{ __('ui.customer_invoice.number') }}</label>
                        <input class="form-control" name="number" id="number" maxlength="100" value="{{ old('number') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label for="amount" class="form-label">{{ __('ui.opening_documents.amount') }} (Rp)</label>
                        <input class="form-control" type="number" name="amount" id="amount" min="0.01" step="0.01" max="{{ number_format($unallocated, 2, '.', '') }}" value="{{ old('amount') }}" required>
                    </div>
                    <div class="col-sm-auto">
                        <label for="invoice_date" class="form-label">{{ __('ui.customer_invoice.invoice_date') }}</label>
                        <input class="form-control" type="date" name="invoice_date" id="invoice_date" max="{{ $journal->journal_date->toDateString() }}" value="{{ old('invoice_date') }}" required>
                    </div>
                    <div class="col-sm-auto">
                        <label for="due_date" class="form-label">{{ __('ui.customer_invoice.due_date') }}</label>
                        <input class="form-control" type="date" name="due_date" id="due_date" value="{{ old('due_date') }}" required>
                    </div>
                    <div class="col-sm-auto"><button class="btn btn-primary">{{ __('ui.opening_documents.record') }}</button></div>
                </form>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>
                    <th>{{ __('ui.customer_invoice.number') }}</th>
                    <th>{{ __('ui.opening_documents.party') }}</th>
                    <th>{{ __('ui.customer_invoice.due_date') }}</th>
                    <th class="text-end">{{ __('ui.opening_documents.amount') }} (Rp)</th>
                    <th class="text-end">{{ __('ui.customer_invoice.outstanding') }} (Rp)</th>
                </tr></thead>
                <tbody>
                    @forelse ($documents as $document)
                        <tr>
                            <td><a href="{{ route('super.opening-documents.show', [$kind, $document->id]) }}">{{ $document->number }}</a></td>
                            <td>{{ ($document->customer ?? $document->supplier)->name }}</td>
                            <td>{{ $document->due_date->toDateString() }}</td>
                            <td class="text-end">{{ \App\Support\DisplayNumber::format($document->amount, 2) }}</td>
                            <td class="text-end">{{ \App\Support\DisplayNumber::format(round($document->amount - ($document->paid ?? 0), 2), 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted text-center">{{ __('ui.opening_documents.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($documents->hasPages())
            <div class="card-footer">{{ $documents->links() }}</div>
        @endif
    </div>
@endsection
