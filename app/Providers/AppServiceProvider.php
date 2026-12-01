<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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

        // Page links for every paginated list ("Showing 1–20 of 47", UX pass).
        Paginator::defaultView('pagination.links');

        // The password rule shown on sign-up and reset (Figma 05): 8+ characters,
        // upper and lower case letters, a number and a symbol.
        Password::defaults(fn () => Password::min(8)->mixedCase()->numbers()->symbols());

        // Admin pages without a model of their own (the dashboard) check this gate as well as
        // the role middleware; pages about a model use that model's policy.
        Gate::define('access-admin', fn (User $user) => $user->role === Role::Admin);
    }
}
