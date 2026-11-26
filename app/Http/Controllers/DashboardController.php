<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Temporary landing page after login. D9 replaces it with a redirect to the role's own dashboard (D10). */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('dashboard', ['user' => $request->user()]);
    }
}
