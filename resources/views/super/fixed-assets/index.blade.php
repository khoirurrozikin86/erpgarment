@extends('layouts.admin')
@section('title', __('ui.fixed_assets.title'))

@section('content')
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <h4 class="page-title mb-0">{{ __('ui.fixed_assets.title') }}</h4>
        @can('fixed-asset.create')
            <a class="btn btn-primary btn-sm" href="{{ route('super.fixed-assets.create') }}">
                <i data-feather="plus" class="icon-sm me-1" aria-hidden="true"></i>{{ __('ui.fixed_assets.register') }}
            </a>
        @endcan
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>
                    <th>{{ __('ui.common.code') }}</th>
                    <th>{{ __('ui.common.name') }}</th>
                    <th>{{ __('ui.fixed_assets.acquired_date') }}</th>
                    <th class="text-end">{{ __('ui.fixed_assets.cost') }}</th>
                    <th class="text-end">{{ __('ui.fixed_assets.book_value') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($assets as $asset)
                        <tr>
                            <td><a href="{{ route('super.fixed-assets.show', $asset) }}">{{ $asset->code }}</a></td>
                            <td>{{ $asset->name }}</td>
                            <td>{{ $asset->acquired_date->toDateString() }}</td>
                            <td class="text-end text-nowrap">Rp {{ \App\Support\DisplayNumber::format($asset->cost, 2) }}</td>
                            <td class="text-end text-nowrap">Rp {{ \App\Support\DisplayNumber::format($asset->cost - ($asset->depreciated ?? 0), 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">{{ __('ui.fixed_assets.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($assets->hasPages())
            <div class="card-footer">{{ $assets->links() }}</div>
        @endif
    </div>
@endsection
