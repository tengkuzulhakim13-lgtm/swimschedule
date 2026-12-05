<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureLocalEnvironment;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\VerifyTelegramSecret;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'local.only' => EnsureLocalEnvironment::class,
            'active' => EnsureAccountIsActive::class,
            'role' => EnsureRole::class,
            'telegram.secret' => VerifyTelegramSecret::class,
        ]);

        // Vercel ends HTTPS at its edge and forwards plain HTTP with X-Forwarded-* headers (which it
        // overwrites, so clients cannot spoof them). Trust them so URLs and assets come out as https.
        $middleware->trustProxies(at: '*');

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Never put these back into the session after a failed form (on top of Laravel's password fields).
        $exceptions->dontFlash(['unlink_password']);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
