<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocaleMiddleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class LocaleController extends Controller
{
    public function update(Request $request, ?string $locale = null): RedirectResponse
    {
        $selected = $locale ?? (string) $request->input('locale', 'en');

        if (! in_array($selected, SetLocaleMiddleware::SUPPORTED_LOCALES, true)) {
            $selected = 'en';
        }

        $request->session()->put('locale', $selected);
        Cookie::queue('sadaco_locale', $selected, 60 * 24 * 365);

        return back();
    }
}
