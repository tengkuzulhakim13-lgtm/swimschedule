<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** GET /admin/payments/{payment}/proof: streams the proof from the private disk after the policy check. */
class PaymentProofController extends Controller
{
    public function __invoke(Payment $payment, PaymentService $payments): StreamedResponse
    {
        Gate::authorize('viewProof', $payment);

        return $payments->proofResponse($payment) ?? abort(404);
    }
}
