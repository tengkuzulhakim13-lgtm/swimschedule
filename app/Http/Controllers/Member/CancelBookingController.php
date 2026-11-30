<?php

namespace App\Http\Controllers\Member;

use App\Exceptions\BookingChangeRefused;
use App\Http\Requests\Member\BookingChangeRequest;
use App\Models\Booking;
use App\Services\EnrolmentService;
use App\Services\RescheduleService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/** Cancel one of the member's own classes after a confirmation step (H7); the booking row is kept as cancelled. */
class CancelBookingController extends MemberPageController
{
    public function create(BookingChangeRequest $request, Booking $booking, EnrolmentService $enrolments, RescheduleService $changes): View
    {
        $booking->load(['swimmer', 'classSession.skillLevel', 'classSession.instructor', 'classSession.pool', 'enrolment.package']);

        return view('member.bookings.cancel', ['booking' => $booking, 'classNumber' => $enrolments->classNumber($booking), 'tooLate' => $changes->refusal($booking)]);
    }

    public function store(BookingChangeRequest $request, Booking $booking, RescheduleService $reschedules): RedirectResponse
    {
        try {
            $reschedules->cancel($booking);
        } catch (BookingChangeRefused $refused) {
            return back()->with('error', $refused->getMessage());
        }

        return redirect()->route('member.schedule', ['tab' => 'cancelled'])->with('status', __('The class is cancelled.'));
    }
}
