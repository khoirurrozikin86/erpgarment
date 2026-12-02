<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<body style="font-family:Arial,sans-serif;color:#202938;line-height:1.6">
    <p>{{ __('ppic.po_greeting', ['name' => $purchaseOrder->supplier?->contact_person ?: $purchaseOrder->supplier?->name ?: __('ui.common.supplier')]) }}</p>

    <p>{{ __('ppic.po_email_intro', ['sender' => $company?->name ?: __('ppic.po_sender'), 'number' => $purchaseOrder->number]) }}</p>

    <p>{{ __('ppic.po_email_request') }}</p>
    <p>{{ __('ui.common.thank_you') }}</p>

    <p style="color:#667085">
        {{ $company?->name ?: __('ppic.po_sender') }}<br>
        @if ($company?->phone){{ $company->phone }}<br>@endif
        @if ($company?->email){{ $company->email }}@endif
    </p>
</body>
</html>
