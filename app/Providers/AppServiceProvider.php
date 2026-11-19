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
        // Page layouts live in resources/views/layouts and are used as <x-layouts::name>.
        Blade::anonymousComponentPath(resource_path('views/layouts'), 'layouts');
    }
}
