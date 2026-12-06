<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The student interface (AM-036). The layout picks the theme the same way.
        Blade::if('learn', fn () => auth()->check() && ! auth()->user()->role->canTeach());
    }
}
