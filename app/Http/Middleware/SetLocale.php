<?php

namespace App\Http\Middleware;

use App\Support\Loc;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Locale precedence: session → signed-in user's preference → cookie → default. */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale')
            ?? $request->user()?->locale
            ?? $request->cookie('locale');

        if (in_array($locale, Loc::LOCALES, true)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
