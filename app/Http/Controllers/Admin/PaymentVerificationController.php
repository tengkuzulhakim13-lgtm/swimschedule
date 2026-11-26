<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectPaymentRequest;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Mark a waiting proof as paid, or reject it with a note (F14). Only the admin, only while waiting. */
class PaymentVerificationController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function markPaid(Payment $payment): RedirectResponse
    {
        Gate::authorize('verify', $payment);
        $this->payments->markPaid($payment);

        return redirect()->route('admin.payments.index')->with('status', __('Payment :reference is marked as paid. The member has been told.', ['reference' => $payment->reference()]));
    }

    public function reject(RejectPaymentRequest $request, Payment $payment): RedirectResponse
    {
        $this->payments->reject($payment, $request->validated('admin_note'));

        return redirect()->route('admin.payments.index')->with('status', __('The proof for :reference was rejected; the payment is unpaid again. The member has been told.', ['reference' => $payment->reference()]));
    }
}
