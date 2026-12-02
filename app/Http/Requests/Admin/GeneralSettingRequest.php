<?php

namespace App\Http\Requests\Admin;

class GeneralSettingRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function attributes(): array
    {
        return [
            'decimal_places' => __('admin_settings.general.decimal_places'),
            'negative_stock' => __('admin_settings.general.negative_stock'),
            'tax_included' => __('admin_settings.general.tax_included'),
        ];
    }

    public function rules(): array
    {
        return [
            'decimal_places' => [
                'required',
                'integer',
                'min:0',
                'max:6',
            ],

            'negative_stock' => [
                'required',
                'boolean',
            ],

            'tax_included' => [
                'required',
                'boolean',
            ],
        ];
    }
}
