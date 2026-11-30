<?php

namespace App\Http\Controllers\Member;

use App\Http\Requests\Member\ScheduleRequest;
use App\Services\Member\MemberSchedule;
use App\Services\WaitlistService;
use Illuminate\Contracts\View\View;

/** My schedule (H6, Figma S5): own swimmers' classes by tab, and the same list as a print view (Download / Save as PDF). */
class ScheduleController extends MemberPageController
{
    public function __construct(private readonly MemberSchedule $schedule, private readonly WaitlistService $waitlist) {}

    public function index(ScheduleRequest $request): View
    {
        $member = $this->member($request);

        return view('member.schedule.index', [...$this->data($request), 'openEnrolments' => $this->schedule->openEnrolments($member), 'waitlist' => $this->waitlist->entriesFor($member)]);
    }

    public function print(ScheduleRequest $request): View
    {
        return view('member.schedule.print', $this->data($request));
    }

    private function data(ScheduleRequest $request): array
    {
        $member = $this->member($request);

        return [
            'member' => $member,
            'tab' => $request->tab(),
            'bookings' => $this->schedule->bookings($member, $request->tab()),
        ];
    }
}
