@extends('layouts.admin')

@section('title', __('ui.common.profile'))

@section('content')
    <h4 class="page-title mb-3">{{ __('ui.common.profile') }}</h4>

    <div class="row g-3">
        <div class="col-12 col-xl-6">
            @include('profile.partials.signature')
        </div>

        @unless (\App\Http\Middleware\RestrictCustomsReportAccess::appliesTo($user))
            <div class="col-12 col-xl-6">
                @include('profile.partials.update-profile-information-form')
            </div>
            <div class="col-12 col-xl-6">
                @include('profile.partials.update-password-form')
            </div>
            <div class="col-12 col-xl-6">
                @include('profile.partials.delete-user-form')
            </div>
        @endunless
    </div>
@endsection
