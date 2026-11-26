<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** /dashboard: sends each signed-in account to its own role's dashboard (used after the OTP). */
class DashboardController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        return redirect()->route(match ($request->user()->role) {
            Role::Admin => 'admin.dashboard',
            Role::Instructor => 'instructor.dashboard',
            Role::Member => 'member.dashboard',
        });
    }
}
