<?php

namespace App\Http\Controllers\Member;

use App\Exceptions\BookingChangeRefused;
use App\Http\Requests\Member\BookingChangeRequest;
use App\Http\Requests\Member\StoreRescheduleRequest;
use App\Models\Booking;
use App\Services\EnrolmentService;
use App\Services\Member\RescheduleOptions;
use App\Services\RescheduleService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/** Ask to move one of the member's own classes to another class at the same level (H7); saved as pending. */
class RescheduleController extends MemberPageController
{
    public function create(BookingChangeRequest $request, Booking $booking, RescheduleOptions $options, EnrolmentService $enrolments, RescheduleService $changes): View
    {
        $booking->load(['swimmer', 'classSession.skillLevel', 'classSession.instructor', 'classSession.pool', 'enrolment.package', 'rescheduleRequests']);
        $sessions = $options->for($booking);

        return view('member.bookings.reschedule', [
            'booking' => $booking,
            'classNumber' => $enrolments->classNumber($booking),
            'sessions' => $sessions,
            'holidays' => $options->holidays($sessions),
            'tooLate' => $changes->refusal($booking),
        ]);
    }

    public function store(StoreRescheduleRequest $request, Booking $booking, RescheduleService $reschedules): RedirectResponse
    {
        try {
            $reschedules->request($booking, (int) $request->validated('class_session_id'));
        } catch (BookingChangeRefused $refused) {
            return back()->with('error', $refused->getMessage());
        }

        return redirect()->route('member.schedule')->with('status', __('Your reschedule request was sent. The club will confirm it.'));
    }
}
