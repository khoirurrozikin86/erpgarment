@extends('layouts.admin')
@section('title', $asset->code)

@section('content')
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <h4 class="page-title mb-0">{{ $asset->code }} — {{ $asset->name }}</h4>
        <a class="btn btn-outline-secondary" href="{{ route('super.fixed-assets.index') }}">{{ __('ui.common.back') }}</a>
    </div>
    @include('super.fixed-assets.feedback')

    <div class="card mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-4">{{ __('ui.fixed_assets.acquired_date') }}</dt><dd class="col-sm-8">{{ $asset->acquired_date->toDateString() }}</dd>
                <dt class="col-sm-4">{{ __('ui.fixed_assets.start_month') }}</dt><dd class="col-sm-8">{{ $asset->depreciation_start->format('Y-m') }}</dd>
                <dt class="col-sm-4">{{ __('ui.fixed_assets.useful_life_months') }}</dt><dd class="col-sm-8">{{ $asset->useful_life_months }}</dd>
                @foreach (['cost' => $asset->cost, 'residual_value' => $asset->residual_value, 'book_value' => $asset->cost - ($asset->depreciated ?? 0)] as $field => $amount)
                    <dt class="col-sm-4">{{ __('ui.fixed_assets.' . $field) }}</dt><dd class="col-sm-8">Rp {{ \App\Support\DisplayNumber::format($amount, 2) }}</dd>
                @endforeach
                @foreach (['asset_account_id' => $asset->assetAccount, 'expense_account_id' => $asset->expenseAccount, 'accumulated_account_id' => $asset->accumulatedAccount] as $field => $account)
                    <dt class="col-sm-4">{{ __('ui.fixed_assets.' . $field) }}</dt><dd class="col-sm-8">{{ $account->code }} — {{ $account->name }}</dd>
                @endforeach
            </dl>
        </div>
        @can('fixed-asset.depreciate')
            @if ($next)
                <form method="POST" action="{{ route('super.fixed-assets.depreciate', $asset) }}" class="card-footer d-flex flex-wrap align-items-center gap-3">
                    @csrf
                    <input type="hidden" name="period" value="{{ $next->format('Y-m') }}">
                    <span>{{ __('ui.fixed_assets.next_period') }} {{ $next->format('Y-m') }}</span>
                    <button class="btn btn-primary" @disabled($next->copy()->endOfMonth()->toDateString() > today()->toDateString())>{{ __('ui.fixed_assets.post') }}</button>
                </form>
            @endif
        @endcan
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <caption class="caption-top px-3">{{ __('ui.fixed_assets.history') }}</caption>
                <thead><tr>
                    <th>{{ __('ui.fixed_assets.period') }}</th>
                    <th>{{ __('ui.modules.journal_number') }}</th>
                    <th class="text-end">{{ __('ui.fixed_assets.depreciation') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($history as $entry)
                        <tr>
                            <td>{{ $entry->period_month->format('Y-m') }}</td>
                            <td>{{ $entry->journal?->number ?? '—' }}</td>
                            <td class="text-end">Rp {{ \App\Support\DisplayNumber::format($entry->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">{{ __('ui.fixed_assets.no_history') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($history->hasPages())
            <div class="card-footer">{{ $history->links() }}</div>
        @endif
    </div>
@endsection
