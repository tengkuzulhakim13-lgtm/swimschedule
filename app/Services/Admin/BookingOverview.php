<?php

namespace App\Services\Admin;

use App\Enums\ClassSessionStatus;
use App\Enums\RescheduleStatus;
use App\Enums\WaitlistStatus;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\RescheduleRequest;
use App\Models\WaitlistEntry;
use App\Services\WaitlistService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * The admin Bookings page (F11): one table per tab (all bookings, reschedule requests,
 * waitlist), each with its relations eager loaded, and the number of rows per tab.
 */
class BookingOverview
{
    public const TABS = ['all', 'reschedule', 'waitlist'];

    public const PER_PAGE = 20;

    public function __construct(private readonly WaitlistService $waitlist) {}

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

    /** Swimmers waiting for a place in a scheduled class, by class and queue position (K2), each with its position in that class's queue. */
    public function waitlist(): LengthAwarePaginator
    {
        $page = $this->waiting()
            ->with(['swimmer.member', 'classSession.skillLevel'])
            ->orderBy('class_session_id')
            ->orderBy('position')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $this->waitlist->withRanks($page->getCollection());

        return $page;
    }

    /** @return array{all: int, reschedule: int, waitlist: int} */
    public function counts(): array
    {
        return [
            'all' => Booking::count(),
            'reschedule' => RescheduleRequest::count(),
            'waitlist' => $this->waiting()->count(),
        ];
    }

    private function waiting(): Builder
    {
        return WaitlistEntry::where('status', WaitlistStatus::Waiting)
            ->whereHas('classSession', fn (Builder $query) => $query->where('status', ClassSessionStatus::Scheduled));
    }
}
