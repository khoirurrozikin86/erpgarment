<?php

return [
    'dashboard' => 'Back to Dashboard',
    'login' => 'Sign in',
    '4xx' => ['Request could not be processed', 'Check your request and try again.'],
    '5xx' => ['Something went wrong', 'Please try again in a moment.'],
    401 => ['Sign-in required', 'Sign in to your account to continue.'],
    402 => ['Payment required', 'Contact your administrator about access to this service.'],
    403 => ['Access denied', 'Your account does not have permission to view this page.'],
    404 => ['Page not found', 'The page may have moved or its address may have changed.'],
    419 => ['Session expired', 'Reopen the page before submitting the form again.'],
    429 => ['Too many requests', 'Wait a moment before trying again.'],
    500 => ['Server error', 'Please try again in a moment.'],
    503 => ['Service unavailable', 'The service is undergoing maintenance or is temporarily unavailable. Please try again later.'],
];
