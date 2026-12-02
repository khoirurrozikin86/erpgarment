<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UnitStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function attributes(): array
    {
        return [
            'code' => __('ui.common.code'),
            'name' => __('ui.common.name'),
            'symbol' => __('ui.master.symbol'),
            'description' => __('ui.common.description'),
            'is_active' => __('ui.common.status'),
        ];
    }

    public function messages(): array
    {
        return array_intersect_key(__('master_validation.validation'), array_flip(['required', 'string', 'max', 'unique', 'boolean']));
    }

    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:30',
                'unique:units,code',
            ],

            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'symbol' => [
                'nullable',
                'string',
                'max:30',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'is_active' => [
                'required',
                'boolean',
            ],
        ];
    }
}
