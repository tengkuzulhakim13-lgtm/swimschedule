<?php

namespace App\Services\Member;

use App\Exceptions\SessionSelectionRefused;
use App\Models\ClassSession;
use App\Models\Package;
use App\Models\Swimmer;
use App\Services\ConflictChecker;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Booking step 2's selection (H4), kept in the BookingWizard session only; nothing is saved
 * to the database here (H5 does that). A class can be chosen when it is available (see
 * AvailableSessions), not full, not already booked by the swimmer, while fewer than the
 * package's classes are chosen, and when it does not overlap another chosen class (same
 * swimmer, same date, times overlapping). The full conflict check comes in Phase I.
 */
class SessionSelection
{
    public function __construct(private readonly BookingWizard $wizard, private readonly AvailableSessions $sessions, private readonly ConflictChecker $conflicts) {}

    /** The chosen classes that are still available, in date order; the others are dropped. */
    public function chosen(Package $package): Collection
    {
        $chosen = $this->sessions->only($package, $this->wizard->sessionIds());

        if ($chosen->count() !== count($this->wizard->sessionIds())) {
            $this->wizard->keepSessions($chosen->modelKeys());
        }

        return $chosen;
    }

    /**
     * @param  int  $limit  how many classes may be chosen (the package's classes, or the classes left when booking more, H11)
     *
     * @throws SessionSelectionRefused
     */
    public function select(Swimmer $swimmer, Package $package, int $sessionId, int $limit, bool $more = false): ClassSession
    {
        $session = $this->sessions->find($package, $sessionId)
            ?? throw new SessionSelectionRefused(__('This class is not available to book.'));
        $chosen = $this->chosen($package);

        if (! $chosen->contains($session)) {
            if ($chosen->count() >= $limit) {
                throw new SessionSelectionRefused($more
                    ? __('You can choose up to :total more classes for :package. Remove one to choose another.', ['total' => $limit, 'package' => $package->name])
                    : __('You can choose up to :total classes for :package. Remove one to choose another.', ['total' => $limit, 'package' => $package->name]));
            }
            $this->refuseIfNotAllowed($swimmer, $session, $chosen);
            $this->wizard->keepSessions([...$this->wizard->sessionIds(), $session->id]);
        }

        return $session;
    }

    public function remove(int $sessionId): void
    {
        $this->wizard->keepSessions(array_diff($this->wizard->sessionIds(), [$sessionId]));
    }

    /** "Wed 9 Dec, 4:00 PM" */
    public static function label(ClassSession $session): string
    {
        return $session->session_date->format('D j M').', '.Carbon::parse($session->start_time)->format('g:i A');
    }

    private function refuseIfNotAllowed(Swimmer $swimmer, ClassSession $session, Collection $chosen): void
    {
        $clash = $this->conflicts->swimmerClash($swimmer, $session, $chosen);

        $reason = match (true) {
            $session->booked_count >= $session->capacity => __('This class is full. Join the waitlist instead.'),
            $swimmer->bookings()->where('class_session_id', $session->id)->exists() => __(':name is already booked on this class.', ['name' => $swimmer->full_name]),
            $clash !== null && $chosen->contains($clash) => __('This class overlaps :when, which you already chose for :name.', ['when' => self::label($clash), 'name' => $swimmer->full_name]),
            $clash !== null => __('This class overlaps :when, which :name is already booked on.', ['when' => self::label($clash), 'name' => $swimmer->full_name]),
            default => null,
        };

        if ($reason !== null) {
            throw new SessionSelectionRefused($reason);
        }
    }
}
