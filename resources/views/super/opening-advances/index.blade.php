@extends('layouts.admin')
@section('title', __('ui.opening_advance.' . $kind))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="page-title mb-0">{{ __('ui.opening_advance.' . $kind) }}</h4>
        <a class="btn btn-outline-secondary" href="{{ route('super.opening-balance.index') }}">{{ __('ui.common.back') }}</a>
    </div>
    @include('super.opening-documents.feedback')

    <div class="card mb-3">
        <div class="card-body">
            <p class="text-muted">{{ __('ui.opening_advance.instructions', ['account' => $kind === 'sales' ? '2140' : '1150']) }}</p>
            <div class="d-flex flex-wrap gap-4">
                <div>{{ __('ui.opening_documents.control') }} <strong>Rp {{ \App\Support\DisplayNumber::format($balance, 2) }}</strong></div>
                <div>{{ __('ui.opening_documents.unallocated') }} <strong>Rp {{ \App\Support\DisplayNumber::format($unallocated, 2) }}</strong></div>
            </div>
            @if ($line)
                <div class="text-muted mt-2">{{ __('ui.opening_balance.journal_date') }} {{ $line->journalEntry->journal_date->toDateString() }} · {{ $line->journalEntry->number }}</div>
            @endif
            @if ($balance <= 0)
                <p class="mt-3 mb-0">{{ __('ui.opening_advance.missing_control') }}</p>
            @elseif ($unallocated > 0 && $parties->isNotEmpty())
                <form method="POST" action="{{ route('super.opening-advances.store', $kind) }}" class="row g-3 mt-1 align-items-end">
                    @csrf
                    <input type="hidden" name="request_id" value="{{ old('request_id', $requestId) }}">
                    <div class="col-md-4">
                        <label for="party_id" class="form-label">{{ $kind === 'sales' ? __('ui.customer_invoice.customer') : __('ui.common.supplier') }}</label>
                        <select class="form-select" name="party_id" id="party_id" required>
                            <option value="">{{ __('ui.modules.select') }}</option>
                            @foreach ($parties as $party)
                                <option value="{{ $party->id }}" @selected(old('party_id') == $party->id)>{{ $party->code }} — {{ $party->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="reference_number" class="form-label">{{ __('ui.common.reference') }}</label>
                        <input class="form-control" name="reference_number" id="reference_number" maxlength="150" value="{{ old('reference_number') }}">
                    </div>
                    <div class="col-md-auto">
                        <label for="amount" class="form-label">{{ __('ui.opening_advance.initial_amount') }} (Rp)</label>
                        <input class="form-control" type="number" name="amount" id="amount" min="0.01" step="0.01"
                            max="{{ number_format($unallocated, 2, '.', '') }}" value="{{ old('amount') }}" required>
                    </div>
                    <div class="col-md-auto"><button class="btn btn-primary">{{ __('ui.common.save') }}</button></div>
                </form>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>
                    <th>{{ __('ui.common.number') }}</th>
                    <th>{{ __('ui.opening_documents.party') }}</th>
                    <th>{{ __('ui.common.reference') }}</th>
                    <th class="text-end">{{ __('ui.opening_advance.initial_amount') }} (Rp)</th>
                    <th class="text-end">{{ __('ui.customer_advance.remaining') }} (Rp)</th>
                </tr></thead>
                <tbody>
                    @forelse ($advances as $advance)
                        <tr>
                            <td>
                                @if ($kind === 'purchase' && auth()->user()->can('supplier-advance.view'))
                                    <a href="{{ route('super.supplier-advances.show', $advance) }}">#{{ $advance->id }}</a>
                                @else
                                    #{{ $advance->id }}
                                @endif
                            </td>
                            <td>{{ $advance->{$partyRelation}->name }}</td>
                            <td>{{ $advance->reference_number ?: '—' }}</td>
                            <td class="text-end">{{ \App\Support\DisplayNumber::format($advance->amount, 2) }}</td>
                            <td class="text-end">{{ \App\Support\DisplayNumber::format(round($advance->amount - ($advance->applied ?? 0), 2), 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">{{ __('ui.opening_advance.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($advances->hasPages())
            <div class="card-footer">{{ $advances->links() }}</div>
        @endif
    </div>
@endsection
