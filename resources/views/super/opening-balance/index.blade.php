@extends('layouts.admin')
@section('title', __('ui.opening_balance.title'))

@section('content')
    <h4 class="page-title mb-3">{{ __('ui.opening_balance.title') }}</h4>
    <div class="d-flex flex-wrap gap-2 mb-3">
        @foreach (['receivable', 'payable'] as $kind)
            <a href="{{ route('super.opening-documents.index', $kind) }}" class="btn btn-outline-primary">{{ __('ui.opening_documents.' . $kind) }}</a>
        @endforeach
        @foreach (['sales', 'purchase'] as $kind)
            <a href="{{ route('super.opening-advances.index', $kind) }}" class="btn btn-outline-primary">{{ __('ui.opening_advance.' . $kind) }}</a>
        @endforeach
    </div>
    @if (session('opening_posted'))
        <div class="alert alert-success" role="status">{{ session('opening_posted') }}</div>
    @endif
    @if ($errors->any())
        <ul class="alert alert-danger ps-4" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @if ($journal)
        <div class="card">
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-md-4">{{ __('ui.opening_balance.start_date') }}</dt><dd class="col-md-8">{{ $startDate }}</dd>
                    <dt class="col-md-4">{{ __('ui.opening_balance.journal_date') }}</dt><dd class="col-md-8">{{ $journal->journal_date->toDateString() }}</dd>
                    <dt class="col-md-4">{{ __('ui.modules.journal_number') }}</dt><dd class="col-md-8">{{ $journal->number }}</dd>
                    @if ($journal->reference_number)
                        <dt class="col-md-4">{{ __('ui.common.reference') }}</dt><dd class="col-md-8">{{ $journal->reference_number }}</dd>
                    @endif
                </dl>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr>
                        <th scope="col">{{ __('ui.common.account') }}</th>
                        <th scope="col" class="text-end">{{ __('ui.common.debit') }} (Rp)</th>
                        <th scope="col" class="text-end">{{ __('ui.common.credit') }} (Rp)</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($journal->lines as $line)
                            <tr>
                                <th scope="row">{{ $line->account->code }} — {{ $line->account->name }}</th>
                                <td class="text-end">{{ \App\Support\DisplayNumber::format($line->debit, 2) }}</td>
                                <td class="text-end">{{ \App\Support\DisplayNumber::format($line->credit, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr>
                        <th scope="row">{{ __('ui.common.total') }}</th>
                        <td class="text-end">{{ \App\Support\DisplayNumber::format($journal->total_debit, 2) }}</td>
                        <td class="text-end">{{ \App\Support\DisplayNumber::format($journal->total_credit, 2) }}</td>
                    </tr></tfoot>
                </table>
            </div>
        </div>
    @elseif ($accounts->count() < 2)
        <div class="alert alert-info">{{ __('ui.opening_balance.missing_accounts') }}</div>
    @else
        <form method="POST" action="{{ route('super.opening-balance.store') }}" class="card" id="opening-form">
            @csrf
            <div class="card-body">
                <p class="text-muted">{{ __('ui.opening_balance.instructions') }}</p>
                <div class="row mb-3 g-3">
                    <div class="col-sm-auto">
                        <label for="start_date" class="form-label">{{ __('ui.opening_balance.start_date') }}</label>
                        <input type="date" name="start_date" id="start_date" class="form-control" value="{{ old('start_date', $startDate) }}" required>
                    </div>
                    <div class="col-sm-5">
                        <label for="reference_number" class="form-label">{{ __('ui.common.reference') }}</label>
                        <input name="reference_number" id="reference_number" class="form-control" maxlength="150" value="{{ old('reference_number') }}">
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-2">
                        <thead><tr>
                            <th scope="col">{{ __('ui.common.account') }}</th>
                            <th scope="col" class="text-end">{{ __('ui.common.debit') }} (Rp)</th>
                            <th scope="col" class="text-end">{{ __('ui.common.credit') }} (Rp)</th>
                            <th></th>
                        </tr></thead>
                        <tbody id="opening-lines">
                            @foreach (collect(old('lines', [[], []]))->take(200)->values() as $index => $line)
                                @include('super.opening-balance.line', ['line' => (array) $line, 'index' => $index])
                            @endforeach
                        </tbody>
                        <tfoot><tr>
                            <th scope="row">{{ __('ui.common.total') }}</th>
                            <td class="text-end" id="opening-debit-total">0</td>
                            <td class="text-end" id="opening-credit-total">0</td>
                            <td></td>
                        </tr></tfoot>
                    </table>
                </div>
                <button type="button" class="btn btn-outline-primary btn-sm" id="opening-add-line">{{ __('ui.modules.add_journal_line') }}</button>
            </div>
            <div class="card-footer text-end">
                <button class="btn btn-primary" type="submit" id="opening-post">{{ __('ui.opening_balance.post') }}</button>
            </div>
        </form>
        <template id="opening-line-template">
            @include('super.opening-balance.line', ['line' => [], 'index' => 0])
        </template>
        <script>
            (() => {
                const lines = document.getElementById('opening-lines');
                const template = document.getElementById('opening-line-template');
                const add = document.getElementById('opening-add-line');
                const post = document.getElementById('opening-post');
                const formatter = new Intl.NumberFormat(document.documentElement.lang, { maximumFractionDigits: 2 });

                const refresh = () => {
                    const totals = { debit: 0, credit: 0 };
                    [...lines.rows].forEach((row, index) => {
                        row.querySelectorAll('[data-field]').forEach(field => {
                            field.name = 'lines[' + index + '][' + field.dataset.field + ']';
                            if (field.type === 'number') totals[field.dataset.field] += Math.round(Number(field.value) * 100);
                        });
                        row.querySelector('[data-remove-line]').disabled = lines.rows.length <= 2;
                    });
                    for (const side of ['debit', 'credit']) {
                        document.getElementById('opening-' + side + '-total').textContent = formatter.format(totals[side] / 100);
                    }
                    add.disabled = lines.rows.length >= 200;
                    post.disabled = totals.debit <= 0 || totals.debit !== totals.credit;
                };

                const addLine = () => lines.append(template.content.cloneNode(true));
                add.addEventListener('click', () => {
                    addLine();
                    refresh();
                    lines.lastElementChild.querySelector('select').focus();
                });
                lines.addEventListener('click', event => {
                    const button = event.target.closest('[data-remove-line]');
                    if (button && lines.rows.length > 2) {
                        button.closest('tr').remove();
                        refresh();
                    }
                });
                lines.addEventListener('input', refresh);
                while (lines.rows.length < 2) addLine();
                refresh();
            })();
        </script>
    @endif
@endsection
