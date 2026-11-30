<?php

namespace App\Services\Member;

use App\Enums\EnrolmentStatus;
use App\Models\Enrolment;
use App\Models\Member;
use App\Models\Package;
use App\Models\Swimmer;
use App\Services\EnrolmentService;
use Illuminate\Contracts\Session\Session;

/**
 * The booking wizard's choices (H3-H5, H11), kept in the server-side session, never trusted
 * from the URL: the swimmer, the package, the chosen class session ids and, when booking more
 * classes for an existing enrolment (H11), its id. Every read re-checks ownership: the swimmer
 * (and enrolment) are looked up through the signed-in member's own swimmers, and anything that
 * is not theirs (or no longer exists or is no longer active) clears the whole wizard.
 */
class BookingWizard
{
    private const KEY = 'booking';

    public function __construct(private readonly Session $session, private readonly EnrolmentService $enrolments) {}

    /** The chosen swimmer, only if it is one of this member's swimmers. */
    public function swimmer(Member $member): ?Swimmer
    {
        $id = $this->session->get(self::KEY.'.swimmer_id');
        $swimmer = $id ? $member->swimmers()->with('skillLevel')->find($id) : null;

        if ($id && ! $swimmer) {
            $this->forget();
        }

        return $swimmer;
    }

    public function package(): ?Package
    {
        $id = $this->session->get(self::KEY.'.package_id');

        return $id ? Package::with('skillLevel')->find($id) : null;
    }

    /** H11: the enrolment more classes are booked for, only if it is an own swimmer's active one; null for a new booking. */
    public function enrolment(Member $member): ?Enrolment
    {
        $id = $this->session->get(self::KEY.'.enrolment_id');
        $enrolment = $id ? Enrolment::whereKey($id)->where('status', EnrolmentStatus::Active)
            ->whereIn('swimmer_id', $member->swimmers()->select('id'))->with('package')->first() : null;

        if ($id && ! $enrolment) {
            $this->forget();
        }

        return $enrolment;
    }

    /** How many classes may be chosen: the classes left on the enrolment (H11), or the package's classes. */
    public function limit(Member $member, Package $package): int
    {
        $enrolment = $this->enrolment($member);

        return $enrolment ? $this->enrolments->classesLeft($enrolment) : $package->total_classes;
    }

    /** Step 1: a new swimmer or package starts a new selection of classes (and leaves "book more" mode). */
    public function choose(Swimmer $swimmer, Package $package): void
    {
        $same = $this->session->get(self::KEY.'.swimmer_id') === $swimmer->id
            && $this->session->get(self::KEY.'.package_id') === $package->id
            && ! $this->session->has(self::KEY.'.enrolment_id');

        $this->session->put(self::KEY, [
            'swimmer_id' => $swimmer->id,
            'package_id' => $package->id,
            'session_ids' => $same ? $this->sessionIds() : [],
        ]);
    }

    /** H11: book more classes for an existing enrolment (no new enrolment or payment). */
    public function continueEnrolment(Enrolment $enrolment): void
    {
        $this->session->put(self::KEY, [
            'swimmer_id' => $enrolment->swimmer_id,
            'package_id' => $enrolment->package_id,
            'enrolment_id' => $enrolment->id,
            'session_ids' => [],
        ]);
    }

    /** @return list<int> the chosen class session ids, in the order they were chosen */
    public function sessionIds(): array
    {
        return array_values(array_map('intval', $this->session->get(self::KEY.'.session_ids', [])));
    }

    /** @param  list<int>  $ids */
    public function keepSessions(array $ids): void
    {
        $this->session->put(self::KEY.'.session_ids', array_values(array_unique(array_map('intval', $ids))));
    }

    public function forget(): void
    {
        $this->session->forget(self::KEY);
    }
}
