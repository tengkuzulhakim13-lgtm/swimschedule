<?php

namespace Database\Seeders\SampleData;

use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Enums\EnrolmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\TestResult;
use App\Models\Admin;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Package;
use App\Models\Pool;
use App\Models\Swimmer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Nur Aina's finished Beginner course: 10 past Saturday classes (09:00-10:00, Pool C,
 * with Aisha), all attended; the last one is the final test, passed, so the enrolment
 * is completed, paid, and has its certificate.
 */
class FinishedEnrolmentSeeder extends Seeder
{
    public const SWIMMER = 'Nur Aina';

    public const PACKAGE = 'Learn to Swim (Beginner)';

    public function run(): void
    {
        $swimmer = Swimmer::where('full_name', self::SWIMMER)->sole();
        $package = Package::where('name', self::PACKAGE)->with('skillLevel')->sole();
        $instructor = SampleAccount::find('aisha')->instructor;
        $saturdays = $this->pastSaturdays($package->total_classes);

        $enrolment = $swimmer->enrolments()->make(['package_id' => $package->id]);
        $enrolment->forceFill(['status' => EnrolmentStatus::Completed, 'completed_at' => $saturdays->last()->copy()->setTime(10, 0)])->save();

        foreach ($saturdays as $number => $date) {
            $session = new ClassSession([
                'instructor_id' => $instructor->id,
                'pool_id' => Pool::where('name', 'Pool C')->value('id'),
                'skill_level_id' => $package->skill_level_id,
                'session_date' => $date->toDateString(),
                'start_time' => '09:00:00',
                'end_time' => '10:00:00',
                'capacity' => 6,
            ]);
            $session->forceFill(['created_by' => Admin::sole()->id, 'status' => ClassSessionStatus::Completed])->save();

            $isFinalTest = $number === $saturdays->count() - 1;
            $enrolment->bookings()->make([
                'swimmer_id' => $swimmer->id,
                'class_session_id' => $session->id,
                'booked_at' => $saturdays->first()->copy()->subWeek(),
                'progress_remark' => $isFinalTest ? 'Passed the final test: 25 m freestyle without stopping.' : ($number === 4 ? 'Good kicking; keep the head down.' : null),
            ])->forceFill([
                'status' => BookingStatus::Confirmed,
                'attendance_status' => AttendanceStatus::Present,
                'test_result' => $isFinalTest ? TestResult::Passed : null,
            ])->save();
        }

        $this->payAndCertify($enrolment, $swimmer, $package, $saturdays, $instructor->user_id);
    }

    private function payAndCertify(Enrolment $enrolment, Swimmer $swimmer, Package $package, $saturdays, int $issuedBy): void
    {
        $enrolment->payment()->make(['amount' => $package->fee, 'method' => 'cash'])
            ->forceFill(['status' => PaymentStatus::Paid, 'paid_at' => $saturdays->first()->copy()->subDays(3)])
            ->save();

        $enrolment->certificate()->create([
            'swimmer_id' => $swimmer->id,
            'swimmer_name' => $swimmer->full_name,
            'level_name' => $package->skillLevel->name,
            'package_name' => $package->name,
            'issued_on' => $saturdays->last()->toDateString(),
            'issued_by' => $issuedBy,
        ]);
    }

    /** The last $count Saturdays before today, oldest first. */
    private function pastSaturdays(int $count)
    {
        $last = today()->subDay()->previous(Carbon::SATURDAY);
        if (today()->subDay()->isSaturday()) {
            $last = today()->subDay();
        }

        return collect(range($count - 1, 0))->map(fn (int $weeksBack) => $last->copy()->subWeeks($weeksBack))->values();
    }
}
