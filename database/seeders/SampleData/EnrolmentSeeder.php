<?php

namespace Database\Seeders\SampleData;

use App\Enums\BookingStatus;
use App\Enums\EnrolmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\RescheduleStatus;
use App\Enums\UserStatus;
use App\Enums\WaitlistStatus;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Package;
use App\Models\Swimmer;
use Illuminate\Database\Seeder;

/**
 * One active enrolment for every swimmer of an approved member, in the package for
 * the swimmer's level, with 2 to 4 bookings on upcoming sessions of that level
 * (never above a session's capacity) and one payment each, spread over the four
 * payment statuses. The first Beginner session fills up and two swimmers wait.
 */
class EnrolmentSeeder extends Seeder
{
    /** swimmer => [payment status, number of classes to book now] */
    private const PLAN = [
        'Nur Aina' => [PaymentStatus::Paid, 4],
        'Adam Aziz' => [PaymentStatus::Unpaid, 2],
        'Arjun Kumar' => [PaymentStatus::PendingVerification, 3],
        'Tan Mei Xin' => [PaymentStatus::PayLater, 3],
        'Tan Jun Wei' => [PaymentStatus::Paid, 4],
        'Hafiz Ismail' => [PaymentStatus::Unpaid, 2],
        'Aisyah Hafiz' => [PaymentStatus::PayLater, 2],
    ];

    /** Beginners who wait for the full first Beginner session, in queue order. */
    private const WAITING = ['Hafiz Ismail', 'Aisyah Hafiz'];

    public function __construct(private readonly SampleProofImage $proofImage = new SampleProofImage) {}

    public function run(): void
    {
        $swimmers = Swimmer::with('skillLevel')
            ->whereHas('member.user', fn ($query) => $query->where('status', UserStatus::Active))
            ->get()->keyBy('full_name');

        $fullSession = $this->upcomingSessions($swimmers['Adam Aziz']->skill_level_id)->first();

        foreach (self::PLAN as $name => [$paymentStatus, $classes]) {
            $enrolment = $this->enrol($swimmers[$name], $paymentStatus);
            $sessions = $this->upcomingSessions($swimmers[$name]->skill_level_id)
                ->when(in_array($name, self::WAITING, true), fn ($all) => $all->reject(fn ($session) => $session->is($fullSession)));

            $this->book($enrolment, $sessions, $classes, $paymentStatus === PaymentStatus::Unpaid ? BookingStatus::Pending : BookingStatus::Confirmed);
        }

        foreach (self::WAITING as $position => $name) {
            $swimmers[$name]->waitlistEntries()->make(['class_session_id' => $fullSession->id, 'position' => $position + 1])
                ->forceFill(['status' => WaitlistStatus::Waiting])->save();
        }

        $this->addRescheduleRequest($swimmers['Tan Mei Xin']);
    }

    private function enrol(Swimmer $swimmer, PaymentStatus $paymentStatus): Enrolment
    {
        $package = Package::where('skill_level_id', $swimmer->skill_level_id)->sole();
        $enrolment = $swimmer->enrolments()->make(['package_id' => $package->id]);
        $enrolment->forceFill(['status' => EnrolmentStatus::Active])->save();

        $payment = $enrolment->payment()->make(['amount' => $package->fee, 'method' => $paymentStatus === PaymentStatus::PayLater ? null : 'bank_transfer']);
        $payment->forceFill(['status' => $paymentStatus, 'paid_at' => $paymentStatus === PaymentStatus::Paid ? now()->subDays(2) : null]);

        if ($paymentStatus === PaymentStatus::PendingVerification) {
            $payment->fill(['proof_path' => $this->proofImage->store(), 'proof_uploaded_at' => now()->subHours(5)]);
        }

        $payment->save();

        return $enrolment;
    }

    private function book(Enrolment $enrolment, $sessions, int $classes, BookingStatus $status): void
    {
        $booked = 0;

        foreach ($sessions as $session) {
            if ($booked === $classes) {
                break;
            }

            if ($session->bookings()->where('status', '!=', BookingStatus::Cancelled)->count() >= $session->capacity) {
                continue;
            }

            $enrolment->bookings()->make([
                'swimmer_id' => $enrolment->swimmer_id,
                'class_session_id' => $session->id,
                'booked_at' => now()->subDays(3),
            ])->forceFill(['status' => $status])->save();
            $booked++;
        }
    }

    private function upcomingSessions(int $skillLevelId)
    {
        return ClassSession::where('skill_level_id', $skillLevelId)
            ->where('session_date', '>', today()->toDateString())
            ->orderBy('session_date')->orderBy('start_time')
            ->get();
    }

    private function addRescheduleRequest(Swimmer $swimmer): void
    {
        $booking = $swimmer->bookings()->with('classSession')->orderBy('id')->first();

        $booking->rescheduleRequests()->make([
            'requested_date' => $booking->classSession->session_date->copy()->addWeek()->toDateString(),
            'requested_time' => '17:00:00',
        ])->forceFill(['status' => RescheduleStatus::Pending])->save();
    }
}
