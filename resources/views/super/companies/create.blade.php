@extends('layouts.admin')

@section('title', __('ui.company_form.create'))

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center gap-2">
            <h5 class="mb-0">{{ __('ui.company_form.create') }}</h5>
            @can('company.view')
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('super.companies.index') }}">{{ __('ui.common.back') }}</a>
            @endcan
        </div>
        <div class="card-body">
            @if (session('company_created'))
                <div class="alert alert-success" role="status">{{ session('company_created') }}</div>
            @endif
            @if ($errors->any())
                <ul class="alert alert-danger ps-4" role="alert">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            <form method="POST" action="{{ route('super.companies.store') }}" enctype="multipart/form-data">
                @csrf
                <section aria-labelledby="company-identity-heading">
                    <h6 id="company-identity-heading" class="text-primary mb-3">{{ __('ui.company_form.identity') }}</h6>
                    <div class="row g-3 g-xl-4">
                        <div class="col-xl-6">
                            @include('super.companies.create-field', ['field' => 'code', 'label' => __('ui.common.code'), 'length' => 50, 'mandatory' => true])
                            @include('super.companies.create-field', ['field' => 'name', 'label' => __('ui.company_form.name'), 'length' => 150, 'mandatory' => true])
                            @include('super.companies.create-field', ['field' => 'tax_number', 'label' => __('ui.company_form.tax_number'), 'length' => 100])
                            @include('super.companies.create-field', ['field' => 'logo', 'label' => __('ui.common.logo'), 'type' => 'file'])
                        </div>
                        <div class="col-xl-6">
                            @include('super.companies.create-field', ['field' => 'email', 'label' => __('ui.common.email'), 'length' => 150, 'type' => 'email'])
                            @include('super.companies.create-field', ['field' => 'phone', 'label' => __('ui.common.phone'), 'length' => 50, 'type' => 'tel'])
                            @include('super.companies.create-field', ['field' => 'website', 'label' => __('ui.company_form.website'), 'length' => 255])
                            <div class="row g-2 align-items-center">
                                <label class="col-md-4 col-form-label col-form-label-sm" for="is_active">{{ __('ui.common.status') }}</label>
                                <div class="col-md-8">
                                    <div class="form-check form-switch mb-0">
                                        <input type="hidden" name="is_active" value="0">
                                        <input type="checkbox" name="is_active" id="is_active" value="1" class="form-check-input" @checked(old('is_active', true))>
                                        <label class="form-check-label" for="is_active">{{ __('ui.company_form.active') }}</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="border-top mt-4 pt-3" aria-labelledby="company-address-heading">
                    <h6 id="company-address-heading" class="text-primary mb-3">{{ __('ui.common.address') }}</h6>
                    <div class="row g-3 g-xl-4">
                        <div class="col-xl-6">
                            @include('super.companies.create-field', ['field' => 'address', 'label' => __('ui.common.address'), 'type' => 'textarea'])
                        </div>
                        <div class="col-xl-6">
                            @include('super.companies.create-field', ['field' => 'city', 'label' => __('ui.common.city'), 'length' => 100])
                            @include('super.companies.create-field', ['field' => 'province', 'label' => __('ui.company_form.province'), 'length' => 100])
                            @include('super.companies.create-field', ['field' => 'postal_code', 'label' => __('ui.company_form.postal_code'), 'length' => 20])
                        </div>
                    </div>
                </section>

                <section class="border-top mt-4 pt-3" aria-labelledby="company-settings-heading">
                    <h6 id="company-settings-heading" class="text-primary mb-3">{{ __('ui.company_form.preferences') }}</h6>
                    <div class="row g-3 g-xl-4">
                        <div class="col-xl-6">
                            @include('super.companies.create-field', ['field' => 'currency', 'label' => __('ui.common.currency'), 'length' => 10, 'default' => 'IDR', 'mandatory' => true])
                            @include('super.companies.create-field', ['field' => 'date_format', 'label' => __('ui.company_form.date_format'), 'length' => 30, 'default' => 'd/m/Y', 'mandatory' => true])
                        </div>
                        <div class="col-xl-6">
                            @include('super.companies.create-field', [
                                'field' => 'timezone', 'label' => __('ui.company_form.timezone'), 'type' => 'select',
                                'options' => ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'], 'default' => 'Asia/Jakarta', 'mandatory' => true,
                            ])
                        </div>
                    </div>
                </section>

                <section class="border-top mt-4 pt-3" aria-labelledby="company-print-heading">
                    <h6 id="company-print-heading" class="text-primary mb-3">{{ __('ui.company_form.print') }}</h6>
                    <div class="row g-3 g-xl-4">
                        @foreach (['invoice', 'receipt'] as $document)
                            <div class="col-xl-6">
                                @foreach (['header', 'footer'] as $placement)
                                    @php($field = $document . '_' . $placement)
                                    @include('super.companies.create-field', ['field' => $field, 'label' => __('ui.company_form.' . $field), 'type' => 'textarea'])
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </section>

                <div class="d-flex justify-content-end gap-2 border-top mt-4 pt-3">
                    @can('company.view')
                        <a href="{{ route('super.companies.index') }}" class="btn btn-outline-secondary">{{ __('ui.common.cancel') }}</a>
                    @endcan
                    <button type="submit" class="btn btn-primary">{{ __('ui.common.save') }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
