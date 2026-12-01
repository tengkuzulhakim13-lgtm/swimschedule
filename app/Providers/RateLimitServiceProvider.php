<?php

namespace App\Providers;

use App\Services\Auth\PendingAccount;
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

        // A second guard on the code page, on top of the 5-wrong-tries lock per code.
        RateLimiter::for('otp', fn (Request $request) => Limit::perMinute(10)
            ->by($request->session()->get(PendingAccount::KEY).'|'.$request->ip())
            ->response(fn (Request $request, array $headers) => $this->tooManyAttempts('code', $headers)));

        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(5)
            ->by($request->ip())
            ->response(fn (Request $request, array $headers) => $this->tooManyAttempts('email', $headers)));

        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(5)
            ->by($request->ip())
            ->response(fn (Request $request, array $headers) => $this->tooManyAttempts('email', $headers)));

        // The Telegram webhook (J2): a plain 429 for callers that send too much.
        RateLimiter::for('telegram-webhook', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));

        // The admin's holiday Sync button (J7): each press calls the outside holidays API.
        RateLimiter::for('holiday-sync', fn (Request $request) => Limit::perMinutes(10, 3)
            ->by((string) $request->user()?->id)
            ->response(fn (Request $request, array $headers) => redirect()->route('admin.holidays.index')
                ->with('error', __('Too many syncs. Try again in :minutes minutes; the stored holidays are unchanged.', ['minutes' => (int) ceil(((int) ($headers['Retry-After'] ?? 600)) / 60)]))));
    }

    private function tooManyAttempts(string $field, array $headers)
    {
        $seconds = (int) ($headers['Retry-After'] ?? 60);

        return back()
            ->withErrors([$field => __('Too many attempts. Try again in :seconds seconds.', ['seconds' => $seconds])])
            ->withInput(request()->except(['password', 'password_confirmation']));
    }
}
