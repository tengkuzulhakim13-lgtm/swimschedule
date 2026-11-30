<?php

namespace App\Services\Admin;

use App\Enums\ClassSessionStatus;
use App\Enums\InstructorStatus;
use App\Exceptions\SessionConflict;
use App\Models\Admin;
use App\Models\ClassSession;
use App\Models\Instructor;
use App\Models\Pool;
use App\Models\SkillLevel;
use App\Services\ConflictChecker;
use App\Services\HolidayLookup;
use Illuminate\Support\Facades\DB;

/**
 * Creates and edits class sessions (F10). The admin who creates one is stored as its
 * creator; a new session is "scheduled". A session on a public holiday is still saved (the
 * page warns). K1: a session that overlaps another (same instructor or pool, same date, not
 * cancelled) is refused; the check and the save run in one transaction with the rows locked.
 */
class ClassSessionService
{
    public function __construct(private readonly HolidayLookup $holidays, private readonly ConflictChecker $conflicts) {}

    /** @param  array{skill_level_id: int, instructor_id: int, pool_id: int, session_date: string, start_time: string, end_time: string, capacity: int}  $data */
    public function create(array $data, Admin $creator): ClassSession
    {
        return DB::transaction(function () use ($data, $creator) {
            $this->ensureNoConflict($data);

            $session = new ClassSession($this->normalise($data));
            $session->created_by = $creator->id;
            $session->status = ClassSessionStatus::Scheduled;
            $session->save();

            return $session;
        });
    }

    /** @param  array{skill_level_id: int, instructor_id: int, pool_id: int, session_date: string, start_time: string, end_time: string, capacity: int}  $data */
    public function update(ClassSession $session, array $data): void
    {
        DB::transaction(function () use ($session, $data) {
            $this->ensureNoConflict($data, $session->id);
            $session->update($this->normalise($data));
        });
    }

    /**
     * Locks the instructor and the pool (so two saves for either wait for each other), then refuses
     * an overlapping session. The session being edited is ignored.
     *
     * @throws SessionConflict
     */
    private function ensureNoConflict(array $data, ?int $ignoreId = null): void
    {
        Instructor::whereKey($data['instructor_id'])->lockForUpdate()->first();
        Pool::whereKey($data['pool_id'])->lockForUpdate()->first();

        $clash = $this->conflicts->sessionClash((int) $data['instructor_id'], (int) $data['pool_id'], $data['session_date'], $data['start_time'], $data['end_time'], $ignoreId);

        if ($clash !== null) {
            throw new SessionConflict($this->conflicts->describe($clash, (int) $data['instructor_id']));
        }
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
