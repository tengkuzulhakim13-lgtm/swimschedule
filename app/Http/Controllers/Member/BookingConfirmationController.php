<?php

namespace App\Http\Controllers\Member;

use App\Http\Requests\Member\BookingStepRequest;
use App\Models\Payment;
use App\Services\EnrolmentService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/** The booking confirmation (H5): reference, swimmer, package and classes of one own payment (another member's: 403). */
class BookingConfirmationController extends MemberPageController
{
    public function __invoke(BookingStepRequest $request, Payment $payment, EnrolmentService $enrolments): View
    {
        Gate::authorize('view', $payment);
        $payment->load(['enrolment.swimmer', 'enrolment.package.skillLevel', 'enrolment.bookings.classSession.pool']);

        return view('member.book.confirmation', [
            'payment' => $payment,
            'enrolment' => $payment->enrolment,
            'classes' => $enrolments->classes($payment->enrolment),
        ]);
    }
}
