@php
    [$heading, $description] = __('error_pages.'.$messageKey);
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $status }} · {{ $heading }}</title>
    <link rel="icon" href="{{ asset('vendor/nobleui/assets/images/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('vendor/nobleui/assets/css/demo1/style.css') }}">
    <style>
        body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 1rem;
            background: var(--bs-body-bg, #f9fafb);
        }

        .error-card {
            width: min(100%, 32rem);
            border-top: .25rem solid var(--bs-primary, #6571ff);
        }

        .error-code {
            color: var(--bs-primary, #6571ff);
            font-weight: 700;
        }

        .error-illustration {
            display: block;
            width: min(100%, 14rem);
            max-height: 9rem;
            margin: 0 auto 1rem;
            object-fit: contain;
        }
    </style>
</head>
<body>
    <main class="card error-card shadow-sm text-center" aria-labelledby="error-title">
        <div class="card-body p-4 p-sm-5">
            @if ($status === 404)
                <img class="error-illustration" src="{{ asset('vendor/nobleui/assets/images/others/404.svg') }}" alt="">
            @endif
            <p class="error-code mb-2">{{ $status }}</p>
            <h1 class="h4 mb-2" id="error-title">{{ $heading }}</h1>
            <p class="text-muted mb-4">{{ $description }}</p>
            <a class="btn btn-primary" href="{{ url($status === 401 ? '/login' : '/super') }}">
                {{ __($status === 401 ? 'error_pages.login' : 'error_pages.dashboard') }}
            </a>
        </div>
    </main>
</body>
</html>
