<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogoutController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $loginRoute = $request->user()->role->canTeach() ? 'login.staff' : 'login';

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('signed_out_locale', app()->getLocale());

        return redirect()->route($loginRoute);
    }
}
