<?php

namespace App\Http\Controllers\Member;

use App\Exceptions\BookingRefused;
use App\Http\Requests\Member\BookingStepRequest;
use App\Http\Requests\Member\ConfirmBookingRequest;
use App\Services\BookingService;
use App\Services\Member\BookingNotices;
use App\Services\Member\BookingWizard;
use App\Services\Member\BookPaymentPage;
use App\Services\Member\SessionSelection;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Booking step 3 (Figma S4): the summary and Pay now or Pay later, then Confirm. The swimmer,
 * package and classes come from the session and are checked again by BookingService.
 */
class BookPaymentController extends BookingStepController
{
    public function __construct(BookingWizard $wizard, private readonly SessionSelection $selection)
    {
        parent::__construct($wizard);
    }

    public function show(BookingStepRequest $request, BookPaymentPage $page): View|RedirectResponse
    {
        $member = $this->member($request);
        [$swimmer, $package] = $this->choices($member) ?? [null, null];

        if ($swimmer === null) {
            return $this->startAgain();
        }
        if ($this->wizard->enrolment($member) !== null) {
            return redirect()->route('member.book.sessions'); // booking more classes (H11) has no payment step
        }
        if ($this->selection->chosen($package)->isEmpty()) {
            return redirect()->route('member.book.sessions')->with('error', __('Choose at least one class.'));
        }

        return view('member.book.payment', $page->data($member, $swimmer, $package));
    }

    public function store(ConfirmBookingRequest $request, BookingService $bookings, BookingNotices $notices): RedirectResponse
    {
        $member = $this->member($request);
        [$swimmer, $package] = $this->choices($member) ?? [null, null];

        if ($swimmer === null) {
            return $this->startAgain();
        }
        if ($this->wizard->enrolment($member) !== null) {
            return redirect()->route('member.book.sessions'); // booking more classes (H11) has no payment step
        }

        try {
            $payment = $bookings->confirm($member, $swimmer, $package, $this->wizard->sessionIds(), $request->choice());
        } catch (BookingRefused $refused) {
            return redirect()->route('member.book.payment')->with('error', $refused->getMessage());
        }

        $this->wizard->forget();
        $notices->confirmed($payment);

        return redirect()->route('member.book.confirmation', $payment);
    }
}
