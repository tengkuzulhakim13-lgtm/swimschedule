<?php

namespace App\Http\Controllers\Member;

use App\Exceptions\BookingRefused;
use App\Http\Requests\Member\BookingStepRequest;
use App\Http\Requests\Member\BookMoreRequest;
use App\Models\Enrolment;
use App\Notifications\ClassesAdded;
use App\Services\BookingService;
use App\Services\MemberNotifier;
use Illuminate\Http\RedirectResponse;

/**
 * Book remaining classes (H11): start the choose-sessions step (H4) for an own active enrolment,
 * then confirm the chosen classes as bookings on it (no new payment).
 */
class BookMoreController extends BookingStepController
{
    public function start(BookMoreRequest $request, Enrolment $enrolment): RedirectResponse
    {
        $this->wizard->continueEnrolment($enrolment);

        return redirect()->route('member.book.sessions');
    }

    public function store(BookingStepRequest $request, BookingService $bookings, MemberNotifier $notifier): RedirectResponse
    {
        $member = $this->member($request);
        $enrolment = $this->wizard->enrolment($member);

        if ($enrolment === null || $this->choices($member) === null) {
            return $this->startAgain();
        }

        try {
            $added = $bookings->addClasses($member, $enrolment, $this->wizard->sessionIds());
        } catch (BookingRefused $refused) {
            return redirect()->route('member.book.sessions')->with('error', $refused->getMessage());
        }

        $this->wizard->forget();
        $notifier->send($request->user(), new ClassesAdded($enrolment->load('swimmer', 'package'), $added));

        return redirect()->route('member.schedule')->with('status', trans_choice(':count class added to :package.|:count classes added to :package.', $added, ['package' => $enrolment->package->name]));
    }
}
