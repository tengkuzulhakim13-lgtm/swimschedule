<?php

namespace Database\Seeders\SampleData;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Enums\EnrolmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Admin;
use App\Models\ClassSession;
use App\Models\Package;
use App\Models\Pool;
use App\Models\SkillLevel;
use Illuminate\Database\Seeder;

/**
 * A complete course to try attendance and the final test (G6): Iman Raj (kumar's second
 * swimmer, Beginner) is enrolled in Learn to Swim (Beginner), paid, with all 10 classes
 * booked with Aisha on the ten Wednesdays before today, 10:00-11:00 in Pool C. No attendance
 * is marked yet, so the instructor can mark class 1 to 10 and then tick Pass on class 10.
 * The slots never overlap other sample sessions (weekdays 16:00-18:00, today's morning
 * classes, Saturdays 09:00 in Pool C).
 */
class AttendanceWalkthroughSeeder extends Seeder
{
    public function run(): void
    {
        $package = Package::where('name', 'Learn to Swim (Beginner)')->sole();
        $level = SkillLevel::where('name', 'Beginner')->sole();
        $aisha = SampleAccount::find('aisha')->instructor;

        $swimmer = SampleAccount::find('kumar')->member->swimmers()->create([
            'full_name' => 'Iman Raj', 'date_of_birth' => '2018-05-06', 'skill_level_id' => $level->id,
        ]);
        $enrolment = $swimmer->enrolments()->make(['package_id' => $package->id])->forceFill(['status' => EnrolmentStatus::Active]);
        $enrolment->save();
        $enrolment->payment()->make(['amount' => $package->fee, 'method' => 'bank_transfer'])
            ->forceFill(['status' => PaymentStatus::Paid, 'paid_at' => now()->subWeeks(11)])->save();

        $wednesday = today()->previous('Wednesday');
        for ($week = 9; $week >= 0; $week--) {
            $session = new ClassSession([
                'instructor_id' => $aisha->id,
                'pool_id' => Pool::where('name', 'Pool C')->value('id'),
                'skill_level_id' => $level->id,
                'session_date' => $wednesday->copy()->subWeeks($week)->toDateString(),
                'start_time' => '10:00:00',
                'end_time' => '11:00:00',
                'capacity' => 4,
            ]);
            $session->created_by = Admin::sole()->id;
            $session->status = ClassSessionStatus::Scheduled;
            $session->save();

            $enrolment->bookings()->make(['swimmer_id' => $swimmer->id, 'class_session_id' => $session->id, 'booked_at' => now()->subWeeks(11)])
                ->forceFill(['status' => BookingStatus::Confirmed])->save();
        }
    }
}
