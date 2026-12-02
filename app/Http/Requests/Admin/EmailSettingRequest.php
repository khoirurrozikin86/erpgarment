<?php

namespace App\Http\Requests\Admin;

class EmailSettingRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function attributes(): array
    {
        return [
            'mail_mailer' => __('admin_settings.email.mailer'),
            'mail_host' => __('admin_settings.email.host'),
            'mail_port' => __('admin_settings.email.port'),
            'mail_username' => __('admin_settings.email.username'),
            'mail_password' => __('admin_settings.email.password'),
            'mail_encryption' => __('admin_settings.email.encryption'),
            'from_name' => __('admin_settings.email.from_name'),
            'from_email' => __('admin_settings.email.from_email'),
            'is_active' => __('ui.common.status'),
        ];
    }

    public function rules(): array
    {
        return [
            'mail_mailer' => [
                'required',
                'string',
                'max:50',
            ],

            'mail_host' => [
                'nullable',
                'string',
                'max:150',
            ],

            'mail_port' => [
                'required',
                'integer',
                'min:1',
                'max:65535',
            ],

            'mail_username' => [
                'nullable',
                'string',
                'max:150',
            ],

            'mail_password' => [
                'nullable',
                'string',
                'max:500',
            ],

            'mail_encryption' => [
                'nullable',
                'in:tls,ssl',
            ],

            'from_name' => [
                'nullable',
                'string',
                'max:150',
            ],

            'from_email' => [
                'nullable',
                'email',
                'max:150',
            ],

            'is_active' => [
                'required',
                'boolean',
            ],
        ];
    }
}
