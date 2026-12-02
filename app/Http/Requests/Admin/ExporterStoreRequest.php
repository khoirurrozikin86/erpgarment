<?php

namespace App\Http\Requests\Admin;

class ExporterStoreRequest extends LocalizedFormRequest
{
    public function authorize(): bool { return true; }

    public function attributes(): array
    {
        return [
            'tax_number' => __('ui.master.tax_number'),
            'name' => __('ui.common.name'),
            'address' => __('ui.common.address'),
            'is_active' => __('ui.common.status'),
        ];
    }

    public function rules(): array
    {
        return [
            'tax_number' => ['nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
