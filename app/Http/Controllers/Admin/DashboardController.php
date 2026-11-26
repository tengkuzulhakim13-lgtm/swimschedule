<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\DashboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/** GET /admin: stat cards and today's classes (Figma 02). */
class DashboardController extends Controller
{
    public function __invoke(DashboardService $dashboard): View
    {
        Gate::authorize('access-admin');

        return view('admin.dashboard', [
            'activeInstructors' => $dashboard->activeInstructors(),
            'classesToday' => $dashboard->classesToday(),
            'bookingsThisWeek' => $dashboard->bookingsThisWeek(),
            'week' => $dashboard->currentWeek(),
            'pendingPayments' => $dashboard->pendingPayments(),
            'todaysClasses' => $dashboard->todaysClasses(),
        ]);
    }
}
