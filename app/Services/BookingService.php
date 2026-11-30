<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\EnrolmentStatus;
use App\Enums\PaymentChoice;
use App\Exceptions\BookingRefused;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Member;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Swimmer;
use App\Services\Member\AvailableSessions;
use App\Services\Member\SessionSelection;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Confirms a booking (H5, business rules 2, 4 and 16) in ONE transaction: everything the
 * wizard chose is checked again with the rows locked, then the enrolment, one booking per
 * class and exactly one payment for the whole package are created. Booking more classes for
 * an existing enrolment (H11) uses the same checks and adds bookings only. Any refusal throws
 * BookingRefused and the transaction rolls back, so nothing is saved.
 */
class BookingService
{
    public function __construct(private readonly AvailableSessions $available, private readonly EnrolmentService $enrolments, private readonly ConflictChecker $conflicts) {}

    /**
     * @param  list<int>  $sessionIds
     *
     * @throws BookingRefused
     */
    public function confirm(Member $member, Swimmer $swimmer, Package $package, array $sessionIds, PaymentChoice $choice): Payment
    {
        return DB::transaction(function () use ($member, $swimmer, $package, $sessionIds, $choice) {
            $swimmer = $member->swimmers()->whereKey($swimmer->id)->lockForUpdate()->first()
                ?? throw new BookingRefused(__('Choose one of your own swimmers.'));

            $this->checkCount($package, $sessionIds);
            $this->checkNoActiveEnrolment($swimmer, $package);
            $sessions = $this->lockedSessions($swimmer, $package, $sessionIds);

            $enrolment = new Enrolment(['swimmer_id' => $swimmer->id, 'package_id' => $package->id]);
            $enrolment->status = EnrolmentStatus::Active;
            $enrolment->save();

            $this->book($enrolment, $sessions);

            $payment = $enrolment->payment()->make(['amount' => $package->fee]);
            $payment->status = $choice->status();
            $payment->save();

            return $payment;
        });
    }

    /**
     * H11: book more classes for an existing enrolment, in ONE transaction with the swimmer, the
     * enrolment and the session rows locked. The enrolment must still be the member's own active
     * one, and at most its classes left (not cancelled, not absent) are added. Bookings only: the
     * enrolment's one payment is not touched and no new payment is created.
     *
     * @param  list<int>  $sessionIds
     * @return int how many classes were added
     *
     * @throws BookingRefused
     */
    public function addClasses(Member $member, Enrolment $enrolment, array $sessionIds): int
    {
        return DB::transaction(function () use ($member, $enrolment, $sessionIds) {
            $swimmer = $member->swimmers()->whereKey($enrolment->swimmer_id)->lockForUpdate()->first()
                ?? throw new BookingRefused(__('Choose one of your own swimmers.'));
            $enrolment = Enrolment::whereKey($enrolment->id)->where('status', EnrolmentStatus::Active)->lockForUpdate()->with('package')->first()
                ?? throw new BookingRefused(__('This package is no longer active, so no classes can be added.'));

            $this->checkCount($enrolment->package, $sessionIds, $this->enrolments->classesLeft($enrolment), more: true);
            $this->book($enrolment, $this->lockedSessions($swimmer, $enrolment->package, $sessionIds));

            return count($sessionIds);
        });
    }

    /** One confirmed booking per class, on the enrolment. */
    private function book(Enrolment $enrolment, Collection $sessions): void
    {
        foreach ($sessions as $session) {
            $booking = $enrolment->bookings()->make(['swimmer_id' => $enrolment->swimmer_id, 'class_session_id' => $session->id, 'booked_at' => now()]);
            $booking->status = BookingStatus::Confirmed;
            $booking->save();
        }
    }

    /** @param  list<int>  $sessionIds */
    private function checkCount(Package $package, array $sessionIds, ?int $limit = null, bool $more = false): void
    {
        $limit ??= $package->total_classes;

        if ($sessionIds === []) {
            throw new BookingRefused(__('Choose at least one class.'));
        }

        if (count($sessionIds) > $limit) {
            throw new BookingRefused($more
                ? __('You can add up to :total more classes to :package.', ['total' => $limit, 'package' => $package->name])
                : __('You can book up to :total classes for :package.', ['total' => $limit, 'package' => $package->name]));
        }
    }

    private function checkNoActiveEnrolment(Swimmer $swimmer, Package $package): void
    {
        $active = $swimmer->enrolments()->where('package_id', $package->id)->where('status', EnrolmentStatus::Active)->exists();

        if ($active) {
            throw new BookingRefused(__(':name already has an active :package enrolment. Book its remaining classes from My schedule.', ['name' => $swimmer->full_name, 'package' => $package->name]));
        }
    }

    /**
     * Locks the chosen session rows, then checks each one is still available (scheduled, future,
     * the package's level, an active instructor), has a seat left, is not booked by the swimmer and
     * does not overlap another chosen class or a class the swimmer already has booked (K1).
     *
     * @param  list<int>  $sessionIds
     */
    private function lockedSessions(Swimmer $swimmer, Package $package, array $sessionIds): Collection
    {
        ClassSession::whereKey($sessionIds)->lockForUpdate()->get();
        $sessions = $this->available->only($package, $sessionIds);

        if ($sessions->count() !== count(array_unique($sessionIds))) {
            throw new BookingRefused(__('One of the chosen classes is no longer available. Please choose your classes again.'));
        }

        $booked = $swimmer->bookings()->whereIn('class_session_id', $sessionIds)->pluck('class_session_id')->all();

        foreach ($sessions as $session) {
            $when = SessionSelection::label($session);

            if (in_array($session->id, $booked, true)) {
                throw new BookingRefused(__(':name is already booked on :when.', ['name' => $swimmer->full_name, 'when' => $when]));
            }
            if ($session->booked_count >= $session->capacity) {
                throw new BookingRefused(__('The class on :when is now full. Remove it and choose another class.', ['when' => $when]));
            }
            if ($clash = $this->conflicts->swimmerClash($swimmer, $session, $sessions)) {
                throw new BookingRefused(__('The class on :when overlaps :other for :name. Remove one of them.', ['when' => $when, 'other' => SessionSelection::label($clash), 'name' => $swimmer->full_name]));
            }
        }

        return $sessions;
    }
}
