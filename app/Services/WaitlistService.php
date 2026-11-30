<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Enums\EnrolmentStatus;
use App\Enums\WaitlistStatus;
use App\Exceptions\WaitlistRefused;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Member;
use App\Models\Package;
use App\Models\Swimmer;
use App\Models\WaitlistEntry;
use App\Notifications\WaitlistPromoted;
use App\Services\Member\AvailableSessions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * K2 waitlist. A member puts their own swimmer on the waitlist of a full class (one entry per swimmer
 * per class). When a seat frees, fillFreedSeats() books the first waiting swimmer who can take it, inside
 * the caller's transaction with the session row locked (never over capacity), under the swimmer's active
 * enrolment at the class's level that has classes left (oldest first). Entries that cannot be promoted are
 * kept. Leaving and promotion delete the entry. No enrolment is stored on the entry.
 */
class WaitlistService
{
    public function __construct(
        private readonly AvailableSessions $available,
        private readonly ConflictChecker $conflicts,
        private readonly EnrolmentService $enrolments,
        private readonly MemberNotifier $notifier,
    ) {}

    /** @throws WaitlistRefused */
    public function join(Swimmer $swimmer, Package $package, int $sessionId): WaitlistEntry
    {
        return DB::transaction(function () use ($swimmer, $package, $sessionId) {
            ClassSession::whereKey($sessionId)->lockForUpdate()->first();
            $session = $this->available->find($package, $sessionId) ?? throw new WaitlistRefused(__('This class is not available to book.'));

            $reason = match (true) {
                $session->booked_count < $session->capacity => __('This class still has free seats. Select it instead.'),
                $session->bookings()->where('swimmer_id', $swimmer->id)->where('status', '!=', BookingStatus::Cancelled)->exists() => __(':name is already booked on this class.', ['name' => $swimmer->full_name]),
                $session->waitlistEntries()->where('swimmer_id', $swimmer->id)->exists() => __(':name is already on the waitlist for this class.', ['name' => $swimmer->full_name]),
                $this->conflicts->swimmerClash($swimmer, $session) !== null => __('This class overlaps another class :name is booked on.', ['name' => $swimmer->full_name]),
                default => null,
            };
            if ($reason !== null) {
                throw new WaitlistRefused($reason);
            }

            $entry = $swimmer->waitlistEntries()->make(['class_session_id' => $session->id, 'position' => (int) $session->waitlistEntries()->max('position') + 1]);
            $entry->status = WaitlistStatus::Waiting;
            $entry->save();

            return $entry;
        });
    }

    public function leave(WaitlistEntry $entry): void
    {
        $entry->delete();
    }

    /**
     * Books waiting swimmers into the freed seats of $session, first come first served. Must run inside the
     * transaction that freed the seat; the member is told only after it commits.
     */
    public function fillFreedSeats(ClassSession $session): void
    {
        $session = ClassSession::whereKey($session->id)->lockForUpdate()->first();
        if ($session === null || $session->status !== ClassSessionStatus::Scheduled || $session->session_date->copy()->setTimeFromTimeString($session->start_time)->lte(now())) {
            return;
        }

        $free = $session->capacity - $session->bookings()->where('status', '!=', BookingStatus::Cancelled)->count();

        foreach ($this->waiting($session)->lockForUpdate()->with('swimmer.member.user')->get() as $entry) {
            if ($free <= 0) {
                return;
            }
            if ($booking = $this->promote($entry, $session)) {
                $free--;
                $user = $entry->swimmer->member->user;
                DB::afterCommit(fn () => $this->notifier->send($user, new WaitlistPromoted($booking->load(['swimmer', 'classSession.skillLevel']))));
            }
        }
    }

    /** Position in the queue of its class: 1 for the first waiting swimmer. */
    public function rank(WaitlistEntry $entry): int
    {
        return $this->waiting($entry->classSession)
            ->where(fn (Builder $query) => $query->where('position', '<', $entry->position)
                ->orWhere(fn (Builder $query) => $query->where('position', $entry->position)->where('id', '<', $entry->id)))
            ->count() + 1;
    }

    /** @return array<int, int> session id => queue position, for one swimmer's entries */
    public function ranksFor(Swimmer $swimmer): array
    {
        return $this->withRanks($swimmer->waitlistEntries()->get())
            ->mapWithKeys(fn (WaitlistEntry $entry) => [$entry->class_session_id => $entry->rank])->all();
    }

    /** Sets ->rank (position in its class's queue) on each entry, with one query for all their classes. */
    public function withRanks(Collection $entries): Collection
    {
        $queues = WaitlistEntry::whereIn('class_session_id', $entries->pluck('class_session_id')->unique())
            ->where('status', WaitlistStatus::Waiting)->orderBy('position')->orderBy('id')
            ->get(['id', 'class_session_id'])->groupBy('class_session_id')
            ->map(fn ($queue) => $queue->pluck('id')->flip());

        return $entries->each(fn (WaitlistEntry $entry) => $entry->rank = ($queues[$entry->class_session_id][$entry->id] ?? 0) + 1);
    }

    /** The member's own swimmers' entries for upcoming scheduled classes, each with its rank. */
    public function entriesFor(Member $member): Collection
    {
        return WaitlistEntry::whereIn('swimmer_id', Swimmer::where('member_id', $member->id)->select('id'))
            ->where('status', WaitlistStatus::Waiting)
            ->whereHas('classSession', fn (Builder $query) => $query->where('status', ClassSessionStatus::Scheduled)->whereDate('session_date', '>=', today()))
            ->with(['swimmer', 'classSession.skillLevel', 'classSession.pool'])
            ->orderBy('id')->get()
            ->pipe(fn (Collection $entries) => $this->withRanks($entries));
    }

    /** One entry: booked under an eligible enrolment, or skipped (null) and kept. */
    private function promote(WaitlistEntry $entry, ClassSession $session): ?Booking
    {
        $swimmer = $entry->swimmer;
        $enrolment = $this->eligibleEnrolment($swimmer, $session);
        $existing = Booking::where('swimmer_id', $swimmer->id)->where('class_session_id', $session->id)->first();

        if ($enrolment === null || ($existing && $existing->status !== BookingStatus::Cancelled) || $this->conflicts->swimmerClash($swimmer, $session) !== null) {
            return null;
        }

        $booking = $existing ?? new Booking(['swimmer_id' => $swimmer->id, 'class_session_id' => $session->id]);
        $booking->fill(['enrolment_id' => $enrolment->id, 'booked_at' => now(), 'progress_remark' => null]);
        $booking->forceFill(['status' => BookingStatus::Confirmed, 'attendance_status' => null, 'test_result' => null])->save();
        $entry->delete();

        return $booking;
    }

    /** The swimmer's oldest active enrolment at the class's level that still has classes left. */
    private function eligibleEnrolment(Swimmer $swimmer, ClassSession $session): ?Enrolment
    {
        return Enrolment::where('swimmer_id', $swimmer->id)
            ->where('status', EnrolmentStatus::Active)
            ->whereHas('package', fn (Builder $query) => $query->where('skill_level_id', $session->skill_level_id))
            ->orderBy('id')->get()
            ->first(fn (Enrolment $enrolment) => $this->enrolments->classesLeft($enrolment) > 0);
    }

    private function waiting(ClassSession $session): Builder
    {
        return WaitlistEntry::where('class_session_id', $session->id)->where('status', WaitlistStatus::Waiting)->orderBy('position')->orderBy('id');
    }
}
