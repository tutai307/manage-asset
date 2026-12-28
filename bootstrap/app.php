<?php

use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsureFeatureEnabled;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->alias(['feature' => EnsureFeatureEnabled::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
        $middleware->web(append: [SetLocale::class, EnsureAccountActive::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A language button on a page whose session expired: reload the page with a fresh token
        // instead of stranding the user on an error page. The token check itself still applies.
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() === 419 && $request->routeIs('locale.switch')) {
                return redirect()->back(fallback: route('login'));
            }
        });
    })->create();
