<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Models\ClassSession;
use App\Models\Swimmer;
use Illuminate\Database\Eloquent\Builder;

/**
 * K1: the one place for overlap rules. Two classes overlap when they are on the same date and
 * one starts before the other ends (back-to-back, 16:00–17:00 then 17:00–18:00, is allowed).
 * Cancelled sessions and cancelled bookings never count.
 */
class ConflictChecker
{
    /**
     * A session that is not cancelled, on the same date, for the same instructor or the same pool,
     * overlapping the given time; null when there is none. Call inside a transaction: matches are locked.
     */
    public function sessionClash(int $instructorId, int $poolId, string $date, string $start, string $end, ?int $ignoreId = null): ?ClassSession
    {
        return ClassSession::where('status', '!=', ClassSessionStatus::Cancelled)
            ->whereDate('session_date', $date)
            ->where(fn (Builder $query) => $query->where('instructor_id', $instructorId)->orWhere('pool_id', $poolId))
            ->where('start_time', '<', $this->time($end))
            ->where('end_time', '>', $this->time($start))
            ->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->with(['instructor', 'pool', 'skillLevel'])
            ->orderBy('start_time')
            ->lockForUpdate()
            ->first();
    }

    /** "Aisha Rahman already teaches Beginner…" or "Pool A is already used…", naming the conflicting session. */
    public function describe(ClassSession $clash, int $instructorId): string
    {
        $when = $clash->session_date->format('D j M').', '.substr($clash->start_time, 0, 5).'–'.substr($clash->end_time, 0, 5);

        return $clash->instructor_id === $instructorId
            ? __('Conflict: :instructor already teaches :level on :when in :pool. Choose another time or instructor.', ['instructor' => $clash->instructor->full_name, 'level' => $clash->skillLevel->name, 'when' => $when, 'pool' => $clash->pool->name])
            : __('Conflict: :pool is already used by :level (:instructor) on :when. Choose another time or pool.', ['pool' => $clash->pool->name, 'level' => $clash->skillLevel->name, 'instructor' => $clash->instructor->full_name, 'when' => $when]);
    }

    /**
     * A class the swimmer already has booked (not cancelled, on a session not cancelled) or has just
     * chosen, that overlaps $session; null when there is none.
     *
     * @param  iterable<ClassSession>  $alsoChosen  classes chosen but not booked yet
     * @param  int|null  $ignoreBookingId  the booking being moved (a reschedule), which does not count
     */
    public function swimmerClash(Swimmer $swimmer, ClassSession $session, iterable $alsoChosen = [], ?int $ignoreBookingId = null): ?ClassSession
    {
        foreach ($alsoChosen as $chosen) {
            if ($chosen->id !== $session->id && $this->overlap($session, $chosen)) {
                return $chosen;
            }
        }

        return ClassSession::where('status', '!=', ClassSessionStatus::Cancelled)
            ->whereKeyNot($session->id)
            ->whereDate('session_date', $session->session_date->toDateString())
            ->where('start_time', '<', $session->end_time)
            ->where('end_time', '>', $session->start_time)
            ->whereHas('bookings', fn (Builder $query) => $query->where('swimmer_id', $swimmer->id)
                ->where('status', '!=', BookingStatus::Cancelled)
                ->when($ignoreBookingId, fn (Builder $query) => $query->whereKeyNot($ignoreBookingId)))
            ->orderBy('start_time')
            ->first();
    }

    private function overlap(ClassSession $a, ClassSession $b): bool
    {
        return $a->session_date->isSameDay($b->session_date) && $a->start_time < $b->end_time && $b->start_time < $a->end_time;
    }

    /** "16:00" or "16:00:00" → "16:00:00", as stored. */
    private function time(string $value): string
    {
        return strlen($value) === 5 ? $value.':00' : $value;
    }
}
