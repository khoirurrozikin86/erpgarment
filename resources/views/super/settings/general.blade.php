@extends('layouts.admin')

@section('title', __( 'ui.common.general_settings' ))

@section('breadcrumb')
    <nav class="page-breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="#">{{ __('ui.common.settings') }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('ui.common.general_settings') }}</li>
        </ol>
    </nav>
@endsection

@section('content')
    <div class="row">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h4 class="page-title mb-1">{{ __('ui.common.general_settings') }}</h4>
                <span class="text-muted">{{ __('admin_settings.general.subtitle') }}</span>
            </div>
        </div>

        <div class="col-12 col-xl-8">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">{{ __('admin_settings.general.title') }}</h6>
                </div>

                <form id="generalSettingForm">
                    @csrf
                    <div class="card-body">
                        <div class="mb-4">
                            <label class="form-label" for="decimal_places">{{ __('admin_settings.general.decimal_places') }}</label>
                            <input type="number" class="form-control" id="decimal_places" name="decimal_places"
                                min="0" max="6" value="{{ $setting->decimal_places }}" required>
                            <div class="form-text">{{ __('admin_settings.general.decimal_help') }}</div>
                        </div>

                        <hr class="my-4">

                        <div class="mb-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="negative_stock" value="1"
                                    id="negative_stock" {{ $setting->negative_stock ? 'checked' : '' }}>
                                <label class="form-check-label" for="negative_stock">{{ __('admin_settings.general.negative_stock') }}</label>
                            </div>
                            <div class="form-text">{{ __('admin_settings.general.negative_help') }}</div>
                        </div>

                        <div class="mb-0">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="tax_included" value="1"
                                    id="tax_included" {{ $setting->tax_included ? 'checked' : '' }}>
                                <label class="form-check-label" for="tax_included">{{ __('admin_settings.general.tax_included') }}</label>
                            </div>
                            <div class="form-text">{{ __('admin_settings.general.tax_help') }}</div>
                        </div>
                    </div>

                    <div class="card-footer d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary btn-sm" id="btnSaveGeneralSetting">
                            <i data-feather="save" class="icon-sm me-1"></i> {{ __('admin_settings.save_settings') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            $('#generalSettingForm').on('submit', function(e) {
                e.preventDefault();

                const button = $('#btnSaveGeneralSetting');
                const originalButton = '<i data-feather="save" class="icon-sm me-1"></i> ' + @js(__('admin_settings.save_settings'));
                button.prop('disabled', true).text(@js(__('ui.workflow.saving')));

                $.ajax({
                    url: @json(route('super.settings.general.update')),
                    type: 'POST',
                    data: {
                        _token: @json(csrf_token()),
                        _method: 'PUT',
                        decimal_places: $('#decimal_places').val(),
                        negative_stock: $('#negative_stock').is(':checked') ? 1 : 0,
                        tax_included: $('#tax_included').is(':checked') ? 1 : 0,
                    },
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: @js(__('ui.master.success')),
                            text: response.message,
                            timer: 1800,
                            showConfirmButton: false,
                        });
                    },
                    error: function(xhr) {
                        const message = Object.values(xhr.responseJSON?.errors ?? {}).flat().join('\n') || xhr.responseJSON?.message || @js(__('admin_settings.save_failed'));
                        Swal.fire({ icon: 'error', title: @js(__('ui.master.failure')), text: message });
                    },
                    complete: function() {
                        button.prop('disabled', false).html(originalButton);
                        if (typeof feather !== 'undefined') feather.replace();
                    }
                });
            });
        });
    </script>
@endpush
