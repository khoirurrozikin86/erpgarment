<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class UnitUpdateRequest extends UnitStoreRequest
{
    public function rules(): array
    {
        $unitId = $this->route('unit')?->id;

        $rules = parent::rules();
        $rules['code'] = ['required', 'string', 'max:30', Rule::unique('units', 'code')->ignore($unitId)];

        return $rules;
    }
}
