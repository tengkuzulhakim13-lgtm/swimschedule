<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * "role" middleware: role:admin, role:instructor or role:member (values of App\Enums\Role).
 * Any other signed-in role gets 403. Use after "auth" and "active".
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        abort_unless($request->user()?->role === Role::from($role), 403);

        return $next($request);
    }
}
