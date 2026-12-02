<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Settings\Services\EmailSettingService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EmailSettingRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class EmailSettingController extends Controller
{
    public function __construct(
        protected EmailSettingService $service
    ) {}

    public function index(): View
    {
        $setting = $this->service->get();

        return view(
            'super.settings.email',
            compact('setting')
        );
    }

    public function update(
        EmailSettingRequest $request
    ): JsonResponse {
        $this->service->update(
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => __('admin_settings.email.saved'),
        ]);
    }

    public function test(Request $request): JsonResponse
    {
        $request->validate([
            'email' => [
                'required',
                'email',
            ],
        ], [
            'email.required' => __('admin_settings.email.test_enter'),
            'email.email' => __('master_validation.validation.email'),
        ], [
            'email' => __('admin_settings.email.test_recipient'),
        ]);

        $setting = $this->service->get();

        if (!$setting->is_active) {
            return response()->json([
                'success' => false,
                'message' => __('admin_settings.email.disabled'),
            ], 422);
        }

        try {
            config([
                'mail.default' => $setting->mail_mailer,

                'mail.mailers.smtp.host' =>
                $setting->mail_host,

                'mail.mailers.smtp.port' =>
                $setting->mail_port,

                'mail.mailers.smtp.username' =>
                $setting->mail_username,

                'mail.mailers.smtp.password' =>
                $setting->mail_password,

                'mail.mailers.smtp.encryption' =>
                $setting->mail_encryption,

                'mail.from.address' =>
                $setting->from_email,

                'mail.from.name' =>
                $setting->from_name,
            ]);

            Mail::raw(
                __('admin_settings.email.test_body'),
                function ($message) use ($request, $setting) {
                    $message
                        ->to($request->email)
                        ->subject(
                            __('admin_settings.email.test_subject', ['sender' => $setting->from_name ?? 'ERP'])
                        );
                }
            );

            return response()->json([
                'success' => true,
                'message' => __('admin_settings.email.test_sent'),
            ]);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => __('admin_settings.email.test_configuration'),
            ], 500);
        }
    }
}
