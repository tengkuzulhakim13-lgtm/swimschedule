<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RecordPaymentRequest;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** One payment's page (F14): record or edit it, and check a proof that is waiting. */
class PaymentRecordController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function edit(Payment $payment): View
    {
        Gate::authorize('update', $payment);
        $payment->load(['enrolment.swimmer.member', 'enrolment.package']);

        return view('admin.payments.edit', [
            'payment' => $payment,
            'statuses' => RecordPaymentRequest::statusesFor($payment->status),
            'proofIsImage' => $this->payments->proofIsImage($payment),
        ]);
    }

    public function update(RecordPaymentRequest $request, Payment $payment): RedirectResponse
    {
        $this->payments->record($payment, $request->validated());

        return redirect()->route('admin.payments.index')->with('status', __('Payment :reference was saved.', ['reference' => $payment->reference()]));
    }
}
