<?php

namespace App\Services\Admin;

use App\Enums\ClassSessionStatus;
use App\Enums\InstructorStatus;
use App\Models\Admin;
use App\Models\ClassSession;
use App\Models\Instructor;
use App\Models\Pool;
use App\Models\SkillLevel;
use App\Services\HolidayLookup;

/**
 * Creates and edits class sessions (F10). The admin who creates one is stored as its
 * creator; a new session is "scheduled". A session on a public holiday is still saved (the
 * page warns). The overlap check for the same instructor or pool is added in Phase I.
 */
class ClassSessionService
{
    public function __construct(private readonly HolidayLookup $holidays) {}

    /** @param  array{skill_level_id: int, instructor_id: int, pool_id: int, session_date: string, start_time: string, end_time: string, capacity: int}  $data */
    public function create(array $data, Admin $creator): ClassSession
    {
        $session = new ClassSession($this->normalise($data));
        $session->created_by = $creator->id;
        $session->status = ClassSessionStatus::Scheduled;
        $session->save();

        return $session;
    }

    /** @param  array{skill_level_id: int, instructor_id: int, pool_id: int, session_date: string, start_time: string, end_time: string, capacity: int}  $data */
    public function update(ClassSession $session, array $data): void
    {
        $session->update($this->normalise($data));
    }

    /** The warning to show when the session's date is a stored public holiday, otherwise null. */
    public function holidayWarning(ClassSession $session): ?string
    {
        $name = $this->holidays->nameOn($session->session_date);

        return $name === null ? null
            : __(':date is a public holiday (:name). The session was saved; make sure the pool is open.', ['date' => $session->session_date->format('D j M Y'), 'name' => $name]);
    }

    /** Choices for the form; only active instructors can be assigned. */
    public function formOptions(): array
    {
        return [
            'skillLevels' => SkillLevel::orderBy('id')->pluck('name', 'id')->all(),
            'instructors' => Instructor::where('status', InstructorStatus::Active)->orderBy('full_name')->pluck('full_name', 'id')->all(),
            'pools' => Pool::orderBy('name')->pluck('name', 'id')->all(),
            'holidays' => $this->holidays->between(today(), today()->addYear()),
        ];
    }

    private function normalise(array $data): array
    {
        return [...$data, 'start_time' => $data['start_time'].':00', 'end_time' => $data['end_time'].':00'];
    }
}
