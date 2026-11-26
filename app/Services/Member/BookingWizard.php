<?php

namespace App\Services\Member;

use App\Models\Member;
use App\Models\Package;
use App\Models\Swimmer;
use Illuminate\Contracts\Session\Session;

/**
 * The booking wizard's choices (H3-H5), kept in the server-side session, never trusted from
 * the URL: the swimmer, the package and the chosen class session ids. Every read re-checks
 * ownership: the swimmer is looked up through the signed-in member's own swimmers, and a
 * swimmer that is not theirs (or no longer exists) clears the whole wizard.
 */
class BookingWizard
{
    private const KEY = 'booking';

    public function __construct(private readonly Session $session) {}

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

    /** Step 1: a new swimmer or package starts a new selection of classes. */
    public function choose(Swimmer $swimmer, Package $package): void
    {
        $same = $this->session->get(self::KEY.'.swimmer_id') === $swimmer->id
            && $this->session->get(self::KEY.'.package_id') === $package->id;

        $this->session->put(self::KEY, [
            'swimmer_id' => $swimmer->id,
            'package_id' => $package->id,
            'session_ids' => $same ? $this->sessionIds() : [],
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
