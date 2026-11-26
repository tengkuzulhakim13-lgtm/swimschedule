<?php

namespace App\Services\Member;

use App\Models\Member;
use App\Models\Package;
use App\Models\Pool;
use App\Models\Swimmer;

/** Everything booking step 2 (Figma S3) shows, for one member's own swimmer and the chosen package. */
class BookSessionsPage
{
    public function __construct(
        private readonly AvailableSessions $sessions,
        private readonly SessionSelection $selection,
        private readonly SwimmerService $swimmers,
    ) {}

    /** @param  array{pool?: ?int, date?: ?string, time?: ?string}  $filters */
    public function data(Member $member, Swimmer $swimmer, Package $package, array $filters): array
    {
        $listed = $this->sessions->list($package, $filters);
        $chosen = $this->selection->chosen($package);

        return [
            'member' => $member,
            'swimmer' => $swimmer,
            'package' => $package,
            'swimmers' => $this->swimmers->forMember($member)->pluck('full_name', 'id')->all(),
            'pools' => Pool::orderBy('name')->pluck('name', 'id')->all(),
            'times' => $this->sessions->startTimes($package),
            'filters' => $filters,
            'listed' => $listed,
            'chosenIds' => $chosen->modelKeys(),
            'finalTestId' => $chosen->count() === $package->total_classes ? $chosen->last()->id : null,
            'bookedIds' => $swimmer->bookings()->pluck('class_session_id')->all(),
            'holidays' => $this->sessions->holidays($listed),
        ];
    }
}
