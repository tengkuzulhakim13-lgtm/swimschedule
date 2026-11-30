<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\RescheduleStatus;
use App\Exceptions\BookingChangeRefused;
use App\Models\Booking;
use App\Models\RescheduleRequest;
use App\Notifications\BookingCancelledByMember;
use App\Notifications\RescheduleRequested;
use App\Services\Member\RescheduleOptions;
use Illuminate\Support\Facades\DB;

/**
 * A member's reschedule request and cancellation (H7, business rule 3). Who may change which
 * booking is BookingPolicy::change; WHEN a booking may still be changed is decided only in
 * ensureCanChange() (the one-day rule, K3). A request is saved as pending (the admin decides in
 * F12); a cancel keeps the row with status "cancelled" and, in the same transaction, gives the
 * freed seat to the waitlist (K2). The admin's own actions never call ensureCanChange().
 */
class RescheduleService
{
    public function __construct(private readonly RescheduleOptions $options, private readonly MemberNotifier $notifier, private readonly WaitlistService $waitlist) {}

    /**
     * The one place for the timing rule (business rule 3, K3): a member may reschedule or cancel
     * only a class that starts at least config('swimschedule.change_notice_hours') hours (24) from now.
     *
     * @throws BookingChangeRefused
     */
    public function ensureCanChange(Booking $booking): void
    {
        $session = $booking->classSession;
        $start = $session->session_date->copy()->setTimeFromTimeString($session->start_time);
        $hours = (int) config('swimschedule.change_notice_hours', 24);
        $cutOff = $start->copy()->subHours($hours);

        if ($start->lte(now())) {
            throw new BookingChangeRefused(__('This class has already started, so it cannot be changed.'));
        }

        if (now()->gt($cutOff)) {
            throw new BookingChangeRefused(__('Too late to change: classes can be rescheduled or cancelled up to :hours hours before they start. This class starts :start, so the cut-off was :cutoff. Please contact the club.', [
                'hours' => $hours, 'start' => $start->format('D j M, g:i A'), 'cutoff' => $cutOff->format('D j M, g:i A'),
            ]));
        }
    }

    /** Why the booking can no longer be changed by the member, or null while it still can (for pages). */
    public function refusal(Booking $booking): ?string
    {
        try {
            $this->ensureCanChange($booking);

            return null;
        } catch (BookingChangeRefused $refused) {
            return $refused->getMessage();
        }
    }

    /** @throws BookingChangeRefused */
    public function request(Booking $booking, int $sessionId): RescheduleRequest
    {
        $request = DB::transaction(function () use ($booking, $sessionId) {
            $booking = $this->locked($booking);

            if ($booking->rescheduleRequests()->where('status', RescheduleStatus::Pending)->exists()) {
                throw new BookingChangeRefused(__('A reschedule request for this class is already waiting for the club.'));
            }

            $target = $this->options->find($booking, $sessionId)
                ?? throw new BookingChangeRefused(__('That class cannot be chosen. Please pick one of the classes listed.'));

            $request = $booking->rescheduleRequests()->make(['requested_session_id' => $target->id, 'requested_date' => $target->session_date->toDateString(), 'requested_time' => $target->start_time]);
            $request->status = RescheduleStatus::Pending;
            $request->save();

            return $request;
        });

        $request->load(['booking.swimmer.member.user', 'booking.classSession.skillLevel']);
        $this->notifier->send($request->booking->swimmer->member->user, new RescheduleRequested($request));

        return $request;
    }

    /** @throws BookingChangeRefused */
    public function cancel(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $locked = $this->locked($booking);
            $locked->status = BookingStatus::Cancelled;
            $locked->save();

            $locked->rescheduleRequests()->where('status', RescheduleStatus::Pending)->update(['status' => RescheduleStatus::Rejected]);
            $this->waitlist->fillFreedSeats($locked->classSession);
        });

        $booking->refresh()->load(['swimmer.member.user', 'classSession.skillLevel']);
        $this->notifier->send($booking->swimmer->member->user, new BookingCancelledByMember($booking));
    }

    /** The booking row locked for this transaction, checked again (not cancelled, still changeable). */
    private function locked(Booking $booking): Booking
    {
        $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail()
            ->load(['swimmer.member.user', 'classSession.skillLevel', 'enrolment.package']);

        if ($locked->status === BookingStatus::Cancelled) {
            throw new BookingChangeRefused(__('This class is already cancelled.'));
        }
        $this->ensureCanChange($locked);

        return $locked;
    }
}
