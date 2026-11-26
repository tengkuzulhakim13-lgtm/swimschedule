<?php

namespace App\Http\Controllers\Instructor;

use App\Services\Instructor\InstructorDashboardService;
use App\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** GET /instructor (Figma I1): own numbers, own upcoming classes, own alerts and the announcements for instructors. */
class DashboardController extends InstructorPageController
{
    public function __invoke(Request $request, NotificationService $notifications): View
    {
        $dashboard = new InstructorDashboardService($this->instructor($request));

        return view('instructor.dashboard', [
            'stats' => $dashboard->stats(),
            'upcoming' => $dashboard->upcoming(),
            'alerts' => $notifications->notificationsFor($request->user())->take(3),
            'announcements' => $notifications->announcementsFor($request->user())->take(3),
        ]);
    }
}
