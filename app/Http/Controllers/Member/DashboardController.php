<?php

namespace App\Http\Controllers\Member;

use App\Services\Member\MemberDashboardService;
use App\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** GET /user (Figma S1): the numbers, upcoming classes and announcements for the member's own swimmers. */
class DashboardController extends MemberPageController
{
    public function __invoke(Request $request, NotificationService $notifications): View
    {
        $member = $this->member($request);
        $dashboard = new MemberDashboardService($member);

        return view('member.dashboard', [
            'member' => $member,
            'stats' => $dashboard->stats(),
            'upcoming' => $dashboard->upcoming(),
            'announcements' => $notifications->announcementsFor($request->user())->take(3),
        ]);
    }
}
