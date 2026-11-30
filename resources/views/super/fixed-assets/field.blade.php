<div class="row g-2 align-items-center mb-2">
    <label class="col-md-5 col-form-label col-form-label-sm" for="{{ $field }}">
        {{ $label }} <span class="text-danger" aria-hidden="true">*</span>
    </label>
    <div class="col-md-7">
        @isset($options)
            <select name="{{ $field }}" id="{{ $field }}" class="form-select form-select-sm @error($field) is-invalid @enderror" required>
                <option value="">{{ __('ui.common.choose_account') }}</option>
                @foreach ($options as $option)
                    <option value="{{ $option->id }}" @selected(old($field) == $option->id)>{{ $option->code }} — {{ $option->name }}</option>
                @endforeach
            </select>
        @else
            <input type="{{ $type ?? 'text' }}" name="{{ $field }}" id="{{ $field }}"
                class="form-control form-control-sm @error($field) is-invalid @enderror" value="{{ old($field, $default ?? '') }}"
                @foreach ($attributes ?? [] as $attribute => $value)
                    {{ $attribute }}="{{ $value }}"
                @endforeach
                required>
        @endisset
        @error($field)
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>
