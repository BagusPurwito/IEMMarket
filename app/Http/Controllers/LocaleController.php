<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;

class LocaleController extends Controller
{
    public function switch(Request $request, string $locale): RedirectResponse
    {
        abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);

        $request->session()->put('locale', $locale);
        App::setLocale($locale);

        if ($user = $request->user()) {
            $user->forceFill(['locale' => $locale])->save();
        }

        Cookie::queue(cookie('iemmarket_locale', $locale, 60 * 24 * 365, '/', null, null, false, false, 'lax'));

        return back();
    }
}
