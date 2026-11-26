<?php

namespace App\Services\Admin;

use App\Enums\RescheduleStatus;
use App\Enums\WaitlistStatus;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\RescheduleRequest;
use App\Models\WaitlistEntry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The admin Bookings page (F11): one table per tab (all bookings, reschedule requests,
 * waitlist), each with its relations eager loaded, and the number of rows per tab.
 */
class BookingOverview
{
    public const TABS = ['all', 'reschedule', 'waitlist'];

    public const PER_PAGE = 20;

    /** Every booking, newest class first. */
    public function bookings(): LengthAwarePaginator
    {
        return Booking::query()
            ->with(['swimmer.member', 'enrolment.package', 'enrolment.payment', 'classSession.skillLevel', 'classSession.instructor'])
            ->orderByDesc(ClassSession::select('session_date')->whereColumn('class_sessions.id', 'bookings.class_session_id'))
            ->orderByDesc(ClassSession::select('start_time')->whereColumn('class_sessions.id', 'bookings.class_session_id'))
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /** Reschedule requests, waiting ones first. */
    public function rescheduleRequests(): LengthAwarePaginator
    {
        return RescheduleRequest::query()
            ->with(['booking.swimmer.member', 'booking.classSession.skillLevel'])
            ->orderByRaw('case when status = ? then 0 else 1 end', [RescheduleStatus::Pending->value])
            ->orderBy('requested_date')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /** Swimmers still waiting or offered a place, by class and queue position. */
    public function waitlist(): LengthAwarePaginator
    {
        return WaitlistEntry::query()
            ->whereIn('status', [WaitlistStatus::Waiting, WaitlistStatus::Offered])
            ->with(['swimmer.member', 'classSession.skillLevel'])
            ->orderBy('class_session_id')
            ->orderBy('position')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /** @return array{all: int, reschedule: int, waitlist: int} */
    public function counts(): array
    {
        return [
            'all' => Booking::count(),
            'reschedule' => RescheduleRequest::count(),
            'waitlist' => WaitlistEntry::whereIn('status', [WaitlistStatus::Waiting, WaitlistStatus::Offered])->count(),
        ];
    }
}
