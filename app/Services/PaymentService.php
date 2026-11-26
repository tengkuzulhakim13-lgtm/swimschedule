<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Notifications\MemberMessage;
use App\Notifications\PaymentConfirmed;
use App\Notifications\PaymentRejected;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Payments for a whole package (one per enrolment). Only the admin records a payment, marks
 * one paid or rejects a proof (F14); a member's proof upload comes in Phase H. Proofs are
 * on the private disk and are only streamed through a controller that checks the policy.
 * The member is told when a payment becomes paid or a proof is rejected.
 */
class PaymentService
{
    public function __construct(private readonly MemberNotifier $notifier) {}

    /**
     * Record or correct a payment: amount, method, status and the payment date (only for paid).
     *
     * @param  array{amount: string, method: ?string, status: string, paid_on?: ?string}  $data
     */
    public function record(Payment $payment, array $data): void
    {
        $wasPaid = $payment->status === PaymentStatus::Paid;
        $status = PaymentStatus::from($data['status']);

        $payment->fill(['amount' => $data['amount'], 'method' => $data['method'] ?? null]);
        $payment->status = $status;
        $payment->paid_at = $status === PaymentStatus::Paid ? Carbon::parse($data['paid_on']) : null;
        if ($status === PaymentStatus::Paid) {
            $payment->admin_note = null;
        }
        $payment->save();

        if ($status === PaymentStatus::Paid && ! $wasPaid) {
            $this->tell($payment, new PaymentConfirmed($payment));
        }
    }

    /** The admin checked the bank account: the waiting proof is accepted. */
    public function markPaid(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $payment->status = PaymentStatus::Paid;
            $payment->paid_at = now();
            $payment->method ??= 'bank_transfer';
            $payment->admin_note = null;
            $payment->save();
        });

        $this->tell($payment, new PaymentConfirmed($payment));
    }

    /** The proof is not accepted: back to unpaid with the admin's note, so the member can upload again. */
    public function reject(Payment $payment, string $note): void
    {
        $payment->status = PaymentStatus::Unpaid;
        $payment->paid_at = null;
        $payment->admin_note = $note;
        $payment->save();

        $this->tell($payment, new PaymentRejected($payment));
    }

    /** Streams the proof from the private disk (inline, not cached), or null when the file is missing. */
    public function proofResponse(Payment $payment): ?StreamedResponse
    {
        $disk = Storage::disk('local');

        if ($payment->proof_path === null || ! $disk->exists($payment->proof_path)) {
            return null;
        }

        $name = $payment->reference().'-proof.'.pathinfo($payment->proof_path, PATHINFO_EXTENSION);

        return $disk->response($payment->proof_path, $name, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function proofIsImage(Payment $payment): bool
    {
        return in_array(strtolower(pathinfo((string) $payment->proof_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'], true);
    }

    private function tell(Payment $payment, MemberMessage $message): void
    {
        $payment->loadMissing(['enrolment.package', 'enrolment.swimmer.member.user']);
        $this->notifier->send($payment->enrolment->swimmer->member->user, $message);
    }
}
