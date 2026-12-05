<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys(config('app.supported_locales'));
        $default = config('app.locale', 'id');
        if (!in_array($default, $supported, true)) {
            $default = 'id';
        }

        $locale = $request->session()->get('locale');
        if (!in_array($locale, $supported, true)) {
            $locale = $request->getPreferredLanguage(array_values(array_unique([$default, ...$supported])));
        }

        App::setLocale(str_replace('_', '-', $locale ?? $default));

        return $next($request);
    }
}
