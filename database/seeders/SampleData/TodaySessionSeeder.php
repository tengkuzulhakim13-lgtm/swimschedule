<?php

namespace Database\Seeders\SampleData;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Enums\EnrolmentStatus;
use App\Models\Admin;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Instructor;
use App\Models\Pool;
use App\Models\SkillLevel;
use Illuminate\Database\Seeder;

/**
 * Three sessions today (07:00, 08:00 and 11:00, in Pools A and B) so the admin dashboard's
 * "Today's classes" has rows. They never overlap the upcoming sessions (from tomorrow) or
 * the finished course (Saturdays 09:00, Pool C). Swimmers with an active enrolment at the
 * session's level are booked, up to the capacity.
 */
class TodaySessionSeeder extends Seeder
{
    /** [start, end, pool, skill level, capacity] */
    private const SESSIONS = [
        ['07:00:00', '08:00:00', 'Pool A', 'Beginner', 6],
        ['08:00:00', '09:00:00', 'Pool B', 'Intermediate', 4],
        ['11:00:00', '12:00:00', 'Pool A', 'Advanced', 1],
    ];

    public function run(): void
    {
        $instructors = Instructor::orderBy('id')->get();

        foreach (self::SESSIONS as $index => [$start, $end, $pool, $level, $capacity]) {
            $session = $this->createSession($instructors[$index % $instructors->count()], $start, $end, $pool, $level, $capacity);
            $this->bookSwimmers($session);
        }
    }

    private function createSession(Instructor $instructor, string $start, string $end, string $pool, string $level, int $capacity): ClassSession
    {
        $session = new ClassSession([
            'instructor_id' => $instructor->id,
            'pool_id' => Pool::where('name', $pool)->value('id'),
            'skill_level_id' => SkillLevel::where('name', $level)->value('id'),
            'session_date' => today()->toDateString(),
            'start_time' => $start,
            'end_time' => $end,
            'capacity' => $capacity,
        ]);
        $session->created_by = Admin::sole()->id;
        $session->status = ClassSessionStatus::Scheduled;
        $session->save();

        $instructor->availabilities()->create([
            'available_date' => today()->toDateString(),
            'start_time' => $start,
            'end_time' => $end,
            'quota' => $capacity,
        ]);

        return $session;
    }

    private function bookSwimmers(ClassSession $session): void
    {
        $enrolments = Enrolment::where('status', EnrolmentStatus::Active)
            ->whereHas('package', fn ($query) => $query->where('skill_level_id', $session->skill_level_id))
            ->orderBy('id')
            ->limit($session->capacity)
            ->get();

        foreach ($enrolments as $enrolment) {
            $enrolment->bookings()->make([
                'swimmer_id' => $enrolment->swimmer_id,
                'class_session_id' => $session->id,
                'booked_at' => now()->subDays(2),
            ])->forceFill(['status' => BookingStatus::Confirmed])->save();
        }
    }
}
