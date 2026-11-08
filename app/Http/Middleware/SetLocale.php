<?php

namespace App\Http\Middleware;

use App\Enums\AppLocale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Apply the interface language: this session's choice, then the user's saved preference, then
 * the language of whoever just signed out on this browser, then the application default.
 *
 * The signed-out language ranks below a saved preference because computers are shared in class:
 * the next student must get their own language.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = AppLocale::tryFrom((string) $request->session()->get('locale'))
            ?? AppLocale::tryFrom((string) $request->user()?->locale)
            ?? AppLocale::tryFrom((string) $request->session()->get('signed_out_locale'));

        if ($locale) {
            app()->setLocale($locale->value);
        }

        return $next($request);
    }
}
