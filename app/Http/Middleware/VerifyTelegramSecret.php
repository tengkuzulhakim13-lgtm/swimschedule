<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The Telegram webhook's first check: the X-Telegram-Bot-Api-Secret-Token header must equal
 * config('services.telegram.webhook_secret'). A missing or wrong header, or no secret
 * configured, is a 403 before anything else runs (fail closed).
 */
class VerifyTelegramSecret
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('services.telegram.webhook_secret');
        $given = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');

        abort_if($secret === '' || ! hash_equals($secret, $given), 403);

        return $next($request);
    }
}
