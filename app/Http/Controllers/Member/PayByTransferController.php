<?php

namespace App\Http\Controllers\Member;

use App\Exceptions\PaymentProofRefused;
use App\Http\Requests\Member\PaymentsPageRequest;
use App\Http\Requests\Member\UploadProofRequest;
use App\Models\Payment;
use App\Services\PaymentProofService;
use App\Services\PaymentSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Pay by bank transfer (H10): the club's bank details and QR, the reference, and the proof upload for an own payment. */
class PayByTransferController extends MemberPageController
{
    public function show(PaymentsPageRequest $request, Payment $payment, PaymentSettingsService $settings): View
    {
        Gate::authorize('pay', $payment);

        return view('member.payments.pay', [
            'payment' => $payment->load(['enrolment.swimmer', 'enrolment.package']),
            'setting' => $settings->current(),
        ]);
    }

    public function store(UploadProofRequest $request, Payment $payment, PaymentProofService $proofs): RedirectResponse
    {
        try {
            $proofs->upload($payment, $request->file('proof'));
        } catch (PaymentProofRefused $refused) {
            return back()->with('error', $refused->getMessage());
        }

        return redirect()->route('member.payments.pay', $payment)
            ->with('status', __("Thanks, your proof was received. It is waiting for the admin's check."));
    }
}
