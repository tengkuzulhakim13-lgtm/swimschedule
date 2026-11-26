<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

/**
 * Named rate limits for the authentication forms. Too many attempts send the user back
 * to the form with a readable message instead of a bare "429" page.
 */
class RateLimitServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by(Str::lower((string) $request->input('login')).'|'.$request->ip())
            ->response(fn (Request $request, array $headers) => $this->tooManyAttempts('login', $headers)));

        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(5)
            ->by($request->ip())
            ->response(fn (Request $request, array $headers) => $this->tooManyAttempts('email', $headers)));
    }

    private function tooManyAttempts(string $field, array $headers)
    {
        $seconds = (int) ($headers['Retry-After'] ?? 60);

        return back()
            ->withErrors([$field => __('Too many attempts. Try again in :seconds seconds.', ['seconds' => $seconds])])
            ->withInput(request()->except(['password', 'password_confirmation']));
    }
}
