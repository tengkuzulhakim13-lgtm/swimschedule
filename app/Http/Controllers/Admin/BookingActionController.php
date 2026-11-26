<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BookingMoveRefused;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateBookingRequest;
use App\Models\Booking;
use App\Services\Admin\BookingActionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Edit and cancel one booking (F12). */
class BookingActionController extends Controller
{
    public function __construct(private readonly BookingActionService $bookings) {}

    public function edit(Booking $booking): View
    {
        Gate::authorize('update', $booking);
        $booking->load(['swimmer.member', 'enrolment.package', 'classSession.skillLevel']);

        return view('admin.bookings.edit', ['booking' => $booking, 'sessions' => $this->bookings->sessionChoices($booking)]);
    }

    public function update(UpdateBookingRequest $request, Booking $booking): RedirectResponse
    {
        try {
            $this->bookings->update($booking, $request->validated());
        } catch (BookingMoveRefused $refused) {
            return back()->withInput()->withErrors(['class_session_id' => $refused->getMessage()]);
        }

        return redirect()->route('admin.bookings.index')->with('status', __('The booking was saved.'));
    }

    public function cancel(Booking $booking): RedirectResponse
    {
        Gate::authorize('cancel', $booking);
        $this->bookings->cancel($booking);

        return back()->with('status', __('The booking was cancelled. The member has been told.'));
    }
}
