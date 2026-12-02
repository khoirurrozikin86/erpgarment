<?php

namespace App\Http\Requests\Admin;

use App\Models\Company;
use Illuminate\Validation\Rule;

class CompanyUpdateRequest extends CompanyStoreRequest
{
    public function rules(): array
    {
        /** @var Company|null $company */
        $company = $this->route('company');

        $rules = parent::rules();
        $rules['code'] = ['required', 'string', 'max:50', Rule::unique('companies', 'code')->ignore($company?->id)];

        return $rules;
    }
}
