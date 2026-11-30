<?php

namespace App\Services\Member;

use App\Enums\PaymentChoice;
use App\Models\Member;
use App\Models\Package;
use App\Models\Swimmer;

/**
 * Everything booking step 3 (Figma S4) shows: the summary of the member's own swimmer, the
 * package, its price and the chosen classes in date order. The last chosen class is the final
 * test (computed: the enrolment's latest class), until more classes are booked later.
 */
class BookPaymentPage
{
    public function __construct(private readonly SessionSelection $selection, private readonly AvailableSessions $sessions) {}

    public function data(Member $member, Swimmer $swimmer, Package $package): array
    {
        $chosen = $this->selection->chosen($package);

        return [
            'member' => $member,
            'swimmer' => $swimmer,
            'package' => $package,
            'chosen' => $chosen,
            'allChosen' => $chosen->count() === $package->total_classes,
            'holidays' => $this->sessions->holidays($chosen),
            'choices' => PaymentChoice::cases(),
        ];
    }
}
