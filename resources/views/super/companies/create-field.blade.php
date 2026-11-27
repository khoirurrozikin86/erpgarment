@php
    $inputType = $type ?? 'text';
    $required = $mandatory ?? false;
    $value = old($field, $default ?? '');
@endphp
<div class="row g-2 {{ $inputType === 'textarea' ? '' : 'align-items-center' }} mb-2">
    <label class="col-md-4 col-form-label col-form-label-sm" for="{{ $field }}">
        {{ $label }} @if ($required)<span class="text-danger" aria-hidden="true">*</span>@endif
    </label>
    <div class="col-md-8">
        @if ($inputType === 'select')
            <select name="{{ $field }}" id="{{ $field }}" class="form-select form-select-sm @error($field) is-invalid @enderror" @required($required)>
                @foreach ($options as $option)
                    <option value="{{ $option }}" @selected($value === $option)>{{ $option }}</option>
                @endforeach
            </select>
        @elseif ($inputType === 'textarea')
            <textarea name="{{ $field }}" id="{{ $field }}" class="form-control form-control-sm @error($field) is-invalid @enderror" rows="3">{{ $value }}</textarea>
        @else
            <input name="{{ $field }}" id="{{ $field }}" type="{{ $inputType }}" class="form-control form-control-sm @error($field) is-invalid @enderror"
                @if ($inputType === 'file')
                    accept=".jpg,.jpeg,.png,.webp" aria-describedby="{{ $field }}-help"
                @else
                    value="{{ $value }}" maxlength="{{ $length }}"
                @endif
                @required($required)>
            @if ($inputType === 'file')
                <div id="{{ $field }}-help" class="form-text">{{ __('ui.company_form.logo_limit') }}</div>
            @endif
        @endif
        @error($field)
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>
