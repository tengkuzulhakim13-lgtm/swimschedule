<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use App\Enums\EnrolmentStatus;
use App\Enums\TestResult;
use App\Exceptions\TestResultRefused;
use App\Models\Booking;
use App\Models\Enrolment;
use App\Models\SwimmerCertificate;
use App\Models\User;
use App\Notifications\CertificateIssued;
use Illuminate\Support\Facades\DB;

/**
 * The final test (G6, business rule 17). Pass is allowed only on the enrolment's final test
 * class, while the enrolment is active, with all of the package's classes booked, and with
 * the swimmer Present on the test class and on every earlier class. Pass runs in one
 * transaction with the booking and enrolment rows locked: the result, the enrolment
 * completed, and exactly one certificate (unique per enrolment). Not passed only records the
 * result; the enrolment stays open (no make-up or retest rules yet).
 */
class CertificateService
{
    public function __construct(private readonly EnrolmentService $enrolments, private readonly MemberNotifier $notifier) {}

    /** @throws TestResultRefused */
    public function pass(Booking $booking, User $issuer): SwimmerCertificate
    {
        $certificate = DB::transaction(function () use ($booking, $issuer) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $enrolment = Enrolment::whereKey($booking->enrolment_id)->lockForUpdate()->with(['package.skillLevel', 'swimmer'])->firstOrFail();
            $booking->setRelation('enrolment', $enrolment);

            if ($reason = $this->passBlocker($booking)) {
                throw new TestResultRefused($reason);
            }

            $booking->forceFill(['test_result' => TestResult::Passed])->save();
            $enrolment->forceFill(['status' => EnrolmentStatus::Completed, 'completed_at' => now()])->save();

            return SwimmerCertificate::firstOrCreate(['enrolment_id' => $enrolment->id], [
                'swimmer_id' => $enrolment->swimmer_id,
                'swimmer_name' => $enrolment->swimmer->full_name,
                'level_name' => $enrolment->package->skillLevel->name,
                'package_name' => $enrolment->package->name,
                'issued_on' => today()->toDateString(),
                'issued_by' => $issuer->id,
            ]);
        });

        if ($certificate->wasRecentlyCreated) { // one message per certificate, never on a repeat
            $this->notifier->send($booking->enrolment()->first()->swimmer->member->user, new CertificateIssued($certificate));
        }

        return $certificate;
    }

    /** @throws TestResultRefused */
    public function notPassed(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($reason = $this->testBlocker($booking)) {
                throw new TestResultRefused($reason);
            }

            $booking->forceFill(['test_result' => TestResult::NotPassed])->save();
        });
    }

    /** Why Pass cannot be ticked on this booking now, or null when it can. */
    public function passBlocker(Booking $booking): ?string
    {
        if ($reason = $this->testBlocker($booking)) {
            return $reason;
        }

        $classes = $this->enrolments->classes($booking->enrolment);
        $total = $this->enrolments->totalClasses($booking->enrolment);

        if ($classes->count() < $total) {
            return __('Only :booked of the package\'s :total classes are booked.', ['booked' => $classes->count(), 'total' => $total]);
        }

        if ($booking->attendance_status !== AttendanceStatus::Present) {
            return __('Mark the swimmer Present on this class and save attendance first.');
        }

        foreach ($classes as $number => $class) {
            if ($class->attendance_status !== AttendanceStatus::Present) {
                return __('Class :number (:date) is not marked Present.', ['number' => $number + 1, 'date' => $class->classSession->session_date->format('D j M')]);
            }
        }

        return null;
    }

    /** Why no test result can be given on this booking, or null. */
    private function testBlocker(Booking $booking): ?string
    {
        $booking->loadMissing('enrolment');

        return match (true) {
            $booking->status === BookingStatus::Cancelled => __('This booking is cancelled.'),
            $booking->enrolment->status === EnrolmentStatus::Completed => __('This enrolment is already completed; its certificate was issued.'),
            $booking->enrolment->status !== EnrolmentStatus::Active => __('This enrolment is not active.'),
            ! $this->enrolments->isFinalTest($booking) => __('Pass and Not passed are only for the final test class.'),
            default => null,
        };
    }
}
