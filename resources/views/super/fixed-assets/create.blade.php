@extends('layouts.admin')

@section('title', __('ui.fixed_assets.register'))

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center gap-2">
            <h5 class="mb-0">{{ __('ui.fixed_assets.register') }}</h5>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('super.fixed-assets.index') }}">{{ __('ui.common.back') }}</a>
        </div>
        <div class="card-body">
            @include('super.fixed-assets.feedback')
            <p class="text-muted mb-3">{{ __('ui.fixed_assets.instructions') }}</p>

            <form method="POST" action="{{ route('super.fixed-assets.store') }}">
                @csrf
                <section aria-labelledby="asset-identity">
                    <h6 id="asset-identity" class="text-primary mb-3">{{ __('ui.fixed_assets.identity_section') }}</h6>
                    <div class="row g-2 g-xl-4">
                        <div class="col-xl-6">
                            @include('super.fixed-assets.field', ['field' => 'code', 'label' => __('ui.common.code'), 'attributes' => ['maxlength' => 50]])
                            @include('super.fixed-assets.field', ['field' => 'name', 'label' => __('ui.common.name'), 'attributes' => ['maxlength' => 150]])
                        </div>
                        <div class="col-xl-6">
                            @include('super.fixed-assets.field', [
                                'field' => 'acquired_date', 'label' => __('ui.fixed_assets.acquired_date'), 'type' => 'date',
                                'default' => today()->toDateString(), 'attributes' => ['max' => today()->toDateString()],
                            ])
                        </div>
                    </div>
                </section>

                <section class="border-top mt-4 pt-3" aria-labelledby="asset-depreciation">
                    <h6 id="asset-depreciation" class="text-primary mb-3">{{ __('ui.fixed_assets.depreciation_section') }}</h6>
                    <div class="row g-2 g-xl-4">
                        <div class="col-xl-6">
                            @include('super.fixed-assets.field', ['field' => 'cost', 'label' => __('ui.fixed_assets.cost'), 'type' => 'number', 'attributes' => ['min' => '0.01', 'step' => '0.01', 'max' => '50000000000000']])
                            @include('super.fixed-assets.field', ['field' => 'residual_value', 'label' => __('ui.fixed_assets.residual_value'), 'type' => 'number', 'default' => '0', 'attributes' => ['min' => 0, 'step' => '0.01']])
                        </div>
                        <div class="col-xl-6">
                            @include('super.fixed-assets.field', ['field' => 'start_month', 'label' => __('ui.fixed_assets.start_month'), 'type' => 'month', 'default' => today()->format('Y-m')])
                            @include('super.fixed-assets.field', ['field' => 'useful_life_months', 'label' => __('ui.fixed_assets.useful_life_months'), 'type' => 'number', 'attributes' => ['min' => 1, 'max' => 1200, 'step' => 1]])
                        </div>
                    </div>
                </section>

                <section class="border-top mt-4 pt-3" aria-labelledby="asset-accounts">
                    <h6 id="asset-accounts" class="text-primary mb-3">{{ __('ui.fixed_assets.accounts_section') }}</h6>
                    <div class="row g-2 g-xl-4">
                        <div class="col-xl-6">
                            @include('super.fixed-assets.field', ['field' => 'asset_account_id', 'label' => __('ui.fixed_assets.asset_account_id'), 'options' => $accounts['asset_account_id']])
                            @include('super.fixed-assets.field', ['field' => 'expense_account_id', 'label' => __('ui.fixed_assets.expense_account_id'), 'options' => $accounts['expense_account_id']])
                        </div>
                        <div class="col-xl-6">
                            @include('super.fixed-assets.field', ['field' => 'accumulated_account_id', 'label' => __('ui.fixed_assets.accumulated_account_id'), 'options' => $accounts['accumulated_account_id']])
                        </div>
                    </div>
                </section>

                <div class="d-flex justify-content-end gap-2 border-top mt-4 pt-3">
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('super.fixed-assets.index') }}">{{ __('ui.common.cancel') }}</a>
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('ui.common.save') }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
