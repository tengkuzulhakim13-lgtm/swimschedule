<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * "active" middleware for every dashboard route: a signed-in account that the admin has
 * not approved yet sees the waiting page, and an inactive account sees the inactive page.
 * Use it after "auth".
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        return match ($request->user()?->status) {
            UserStatus::Active => $next($request),
            UserStatus::Pending => redirect()->route('account.pending'),
            default => redirect()->route('account.inactive'),
        };
    }
}
