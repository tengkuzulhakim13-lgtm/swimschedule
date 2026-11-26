<?php

namespace App\Services\Instructor;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Instructor;
use App\Services\CertificateService;
use App\Services\EnrolmentService;
use Illuminate\Database\Eloquent\Collection;

/**
 * Class roster (G5, Figma I4) for one of the instructor's own sessions: the booked swimmers
 * (bookings not cancelled), each with "Class N of M" and whether this is their final test.
 */
class RosterService
{
    public function __construct(private readonly EnrolmentService $enrolments, private readonly CertificateService $certificates) {}

    /** The session shown when none is chosen: the next own class from today, else the latest past one. */
    public function defaultSession(Instructor $instructor): ?ClassSession
    {
        $own = ClassSession::where('instructor_id', $instructor->id)->where('status', '!=', ClassSessionStatus::Cancelled);

        return (clone $own)->whereDate('session_date', '>=', today())->orderBy('session_date')->orderBy('start_time')->first()
            ?? $own->orderByDesc('session_date')->orderByDesc('start_time')->first();
    }

    /** Own classes for the chips: a week back to two weeks ahead (at most 10), plus the chosen one. */
    public function choices(Instructor $instructor, ?ClassSession $selected): Collection
    {
        $choices = ClassSession::where('instructor_id', $instructor->id)
            ->where('status', '!=', ClassSessionStatus::Cancelled)
            ->whereDate('session_date', '>=', today()->subWeek())
            ->whereDate('session_date', '<=', today()->addWeeks(2))
            ->with('skillLevel')
            ->orderBy('session_date')->orderBy('start_time')
            ->limit(10)
            ->get();

        if ($selected && ! $choices->contains($selected)) {
            $choices->push($selected->load('skillLevel'));
        }

        return $choices->sortBy(fn (ClassSession $session) => $session->session_date->toDateString().' '.$session->start_time)->values();
    }

    /** @return list<array{booking: Booking, number: ?int, total: int, final: bool, passBlocker: ?string}> */
    public function rows(ClassSession $session): array
    {
        return $session->bookings()
            ->where('status', '!=', BookingStatus::Cancelled)
            ->with([
                'swimmer.skillLevel', 'swimmer.member',
                'enrolment.package.skillLevel',
                'enrolment.bookings.classSession',
            ])
            ->get()
            ->sortBy('swimmer.full_name')
            ->map(fn (Booking $booking) => [
                'booking' => $booking,
                'number' => $this->enrolments->classNumber($booking),
                'total' => $this->enrolments->totalClasses($booking->enrolment),
                'final' => $final = $this->enrolments->isFinalTest($booking),
                'passBlocker' => $final ? $this->certificates->passBlocker($booking) : null,
            ])
            ->values()->all();
    }
}
