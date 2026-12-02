<?php

namespace App\Http\Requests\Admin;

class CompanyStoreRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function attributes(): array
    {
        return [
            'code' => __('ui.common.code'),
            'name' => __('ui.company_form.name'),
            'logo' => __('ui.common.logo'),
            'email' => __('ui.common.email'),
            'phone' => __('ui.common.phone'),
            'website' => __('ui.company_form.website'),
            'tax_number' => __('ui.company_form.tax_number'),
            'address' => __('ui.common.address'),
            'city' => __('ui.common.city'),
            'province' => __('ui.company_form.province'),
            'postal_code' => __('ui.company_form.postal_code'),
            'currency' => __('ui.common.currency'),
            'timezone' => __('ui.company_form.timezone'),
            'date_format' => __('ui.company_form.date_format'),
            'invoice_header' => __('ui.company_form.invoice_header'),
            'invoice_footer' => __('ui.company_form.invoice_footer'),
            'receipt_header' => __('ui.company_form.receipt_header'),
            'receipt_footer' => __('ui.company_form.receipt_footer'),
            'is_active' => __('ui.common.status'),
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'logo.image' => __('master_validation.validation.logo_image'),
            'logo.mimes' => __('master_validation.validation.logo_image'),
            'logo.max' => __('ui.company_form.logo_limit'),
            'logo.uploaded' => __('master_validation.validation.logo_uploaded'),
        ];
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', 'unique:companies,code'],
            'name' => ['required', 'string', 'max:150'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'string', 'max:255'],
            'tax_number' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'currency' => ['required', 'string', 'max:10'],
            'timezone' => ['required', 'string', 'max:50'],
            'date_format' => ['required', 'string', 'max:30'],
            'invoice_header' => ['nullable', 'string'],
            'invoice_footer' => ['nullable', 'string'],
            'receipt_header' => ['nullable', 'string'],
            'receipt_footer' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
