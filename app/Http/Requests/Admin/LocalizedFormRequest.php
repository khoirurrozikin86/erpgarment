<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

abstract class LocalizedFormRequest extends FormRequest
{
    public function messages(): array
    {
        return array_intersect_key(__('master_validation.validation'), array_flip([
            'required', 'string', 'max', 'min', 'unique', 'boolean', 'integer', 'in', 'email',
        ]));
    }
}
