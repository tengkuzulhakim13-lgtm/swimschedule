<?php

namespace App\Services\Member;

use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use App\Enums\EnrolmentStatus;
use App\Models\Booking;
use App\Models\Enrolment;
use App\Models\SkillLevel;
use App\Models\Swimmer;
use App\Services\EnrolmentService;

/**
 * Progress and attendance of ONE swimmer (H8, Figma S6). The controller passes only one of the
 * signed-in member's own swimmers. "Classes" = the swimmer's bookings that are not cancelled.
 * - Current level: the swimmer's skill level (set by the instructor); caption: the next level.
 * - Attendance rate: Present out of the classes marked Present or Absent.
 * - Classes attended: classes marked Present, in every package.
 * - Package progress, per enrolment that is not cancelled: Present classes of the package's classes,
 *   the final test (the enrolment's last class, computed) with its date and result.
 * - Attendance history: classes marked Present or Absent, newest first, with the remark.
 */
class SwimmerProgress
{
    public function __construct(private readonly EnrolmentService $enrolments) {}

    public function for(Swimmer $swimmer): array
    {
        $classes = $swimmer->bookings()->where('status', '!=', BookingStatus::Cancelled)
            ->with(['classSession.skillLevel', 'classSession.instructor', 'enrolment.package', 'enrolment.bookings.classSession'])
            ->get()
            ->sortByDesc(fn (Booking $booking) => [$booking->classSession->session_date->toDateString(), $booking->classSession->start_time])
            ->values();
        $marked = $classes->whereNotNull('attendance_status');
        $present = $marked->where('attendance_status', AttendanceStatus::Present)->count();
        $levels = SkillLevel::orderBy('id')->get();

        return [
            'level' => $swimmer->skillLevel,
            'nextLevel' => $levels->first(fn (SkillLevel $level) => $level->id > $swimmer->skill_level_id),
            'levels' => $levels,
            'present' => $present,
            'marked' => $marked->count(),
            'packages' => $this->packages($swimmer),
            'history' => $marked->each(fn (Booking $booking) => $booking->class_number = $this->enrolments->classNumber($booking)),
            'latestRemark' => $classes->first(fn (Booking $booking) => filled($booking->progress_remark))?->progress_remark,
        ];
    }

    /** @return list<array{enrolment: Enrolment, total: int, booked: int, attended: int, finalTest: ?Booking}> */
    private function packages(Swimmer $swimmer): array
    {
        return $swimmer->enrolments()->where('status', '!=', EnrolmentStatus::Cancelled)
            ->with(['package.skillLevel', 'bookings.classSession', 'certificate'])->latest('id')->get()
            ->map(function (Enrolment $enrolment) {
                $classes = $this->enrolments->classes($enrolment);

                return [
                    'enrolment' => $enrolment,
                    'total' => $enrolment->package->total_classes,
                    'booked' => $classes->count(),
                    'attended' => $classes->where('attendance_status', AttendanceStatus::Present)->count(),
                    'finalTest' => $classes->last(),
                ];
            })->all();
    }
}
