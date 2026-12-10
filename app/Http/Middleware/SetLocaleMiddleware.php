<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleMiddleware
{
    /**
     * @var list<string>
     */
    public const SUPPORTED_LOCALES = ['en', 'ceb', 'fil', 'tl'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = (string) ($request->session()->get('locale')
            ?? $request->cookie('sadaco_locale')
            ?? config('app.locale', 'en'));

        if (! in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $locale = 'en';
        }

        App::setLocale($locale);

        return $next($request);
    }
}
