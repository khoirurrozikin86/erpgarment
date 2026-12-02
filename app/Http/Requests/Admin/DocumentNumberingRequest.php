<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class DocumentNumberingRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function attributes(): array
    {
        return [
            'prefix' => __('admin_settings.numbering.prefix'),
            'format' => __('admin_settings.numbering.format'),
            'next_number' => __('admin_settings.numbering.next_number'),
            'number_length' => __('admin_settings.numbering.number_length'),
            'reset_period' => __('admin_settings.numbering.reset_period'),
            'is_active' => __('ui.common.status'),
        ];
    }

    public function rules(): array
    {
        return [
            'prefix' => [
                'required',
                'string',
                'max:20',
            ],

            'format' => [
                'required',
                'string',
                'max:100',
            ],

            'next_number' => [
                'required',
                'integer',
                'min:1',
            ],

            'number_length' => [
                'required',
                'integer',
                'min:1',
                'max:10',
            ],

            'reset_period' => [
                'required',
                Rule::in([
                    'never',
                    'yearly',
                    'monthly',
                ]),
            ],

            'is_active' => [
                'required',
                'boolean',
            ],
        ];
    }
}
