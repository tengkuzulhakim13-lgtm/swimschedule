<?php

namespace Database\Seeders\SampleData;

use App\Enums\ClassSessionStatus;
use App\Models\Admin;
use App\Models\ClassSession;
use App\Models\Instructor;
use App\Models\Pool;
use App\Models\SkillLevel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * 20 upcoming sessions: the 10 weekdays in the next 14 days, two per day
 * (16:00-17:00 in Pool A and 17:00-18:00 in Pool B). The slots never overlap,
 * so no instructor or pool is double-booked. Each session is also one of the
 * instructor's availability slots. The first Beginner session has room for 2
 * swimmers only, so the sample bookings fill it and two swimmers wait.
 */
class ClassSessionSeeder extends Seeder
{
    public const FULL_SESSION_CAPACITY = 2;

    public function run(): void
    {
        $instructors = Instructor::orderBy('id')->get();
        $levels = SkillLevel::orderBy('id')->get();
        $slots = [
            ['16:00:00', '17:00:00', Pool::where('name', 'Pool A')->value('id'), 6],
            ['17:00:00', '18:00:00', Pool::where('name', 'Pool B')->value('id'), 4],
        ];

        foreach ($this->upcomingWeekdays() as $day => $date) {
            foreach ($slots as $slot => [$start, $end, $poolId, $capacity]) {
                $instructor = $instructors[($day + $slot) % $instructors->count()];

                $this->createSession($instructor, $levels[($day + $slot) % $levels->count()]->id, $poolId, $date, $start, $end, $capacity);
            }
        }

        ClassSession::where('skill_level_id', $levels->firstWhere('name', 'Beginner')->id)
            ->orderBy('session_date')->orderBy('start_time')->first()
            ->update(['capacity' => self::FULL_SESSION_CAPACITY]);
    }

    /** @return list<Carbon> the weekdays from tomorrow up to 14 days ahead */
    private function upcomingWeekdays(): array
    {
        $days = [];
        for ($date = today()->addDay(); $date->lte(today()->addDays(14)); $date = $date->copy()->addDay()) {
            if ($date->isWeekday()) {
                $days[] = $date->copy();
            }
        }

        return $days;
    }

    private function createSession(Instructor $instructor, int $levelId, int $poolId, Carbon $date, string $start, string $end, int $capacity): void
    {
        $session = new ClassSession([
            'instructor_id' => $instructor->id,
            'pool_id' => $poolId,
            'skill_level_id' => $levelId,
            'session_date' => $date->toDateString(),
            'start_time' => $start,
            'end_time' => $end,
            'capacity' => $capacity,
        ]);
        $session->created_by = Admin::sole()->id;
        $session->status = ClassSessionStatus::Scheduled;
        $session->save();

        $instructor->availabilities()->create([
            'available_date' => $date->toDateString(),
            'start_time' => $start,
            'end_time' => $end,
            'quota' => $capacity,
        ]);
    }
}
