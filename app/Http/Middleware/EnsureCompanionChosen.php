<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * AM-040: a student's journey starts by choosing a companion and a level.
 */
class EnsureCompanionChosen
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->mustChooseCompanion() && $request->isMethod('GET')) {
            return redirect()->route('companion.edit');
        }

        return $next($request);
    }
}
