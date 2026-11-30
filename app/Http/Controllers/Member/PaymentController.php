<?php

namespace App\Http\Controllers\Member;

use App\Http\Requests\Member\PaymentsPageRequest;
use App\Models\Payment;
use App\Services\Member\MemberPayments;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/** Payments (H9, Figma S7): own totals and history, and a printable receipt for a paid payment. */
class PaymentController extends MemberPageController
{
    public function index(PaymentsPageRequest $request, MemberPayments $payments): View
    {
        $member = $this->member($request);

        return view('member.payments.index', ['totals' => $payments->totals($member), 'payments' => $payments->history($member)]);
    }

    public function receipt(PaymentsPageRequest $request, Payment $payment): View
    {
        Gate::authorize('receipt', $payment);

        return view('member.payments.receipt', [
            'payment' => $payment->load(['enrolment.swimmer.member', 'enrolment.package.skillLevel']),
        ]);
    }
}
