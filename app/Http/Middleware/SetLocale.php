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
        $locale = $request->session()->get('locale', config('app.locale', 'id'));
        App::setLocale(is_string($locale) && array_key_exists($locale, config('app.supported_locales')) ? $locale : 'id');

        return $next($request);
    }
}
