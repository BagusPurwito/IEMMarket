<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const SUPPORTED = ['id', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $candidate = $request->session()->get('locale')
            ?? $request->cookie('iemmarket_locale')
            ?? $request->user()?->locale
            ?? config('app.locale', 'id');

        $locale = in_array($candidate, self::SUPPORTED, true) ? $candidate : 'id';
        App::setLocale($locale);

        return $next($request);
    }
}
