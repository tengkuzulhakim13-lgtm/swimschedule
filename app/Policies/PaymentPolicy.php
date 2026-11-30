<?php

namespace App\Policies;

use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\Payment;
use App\Models\User;

/**
 * Payments (Admin07). Only the admin lists, records and checks payments; a payment becomes
 * paid only when the admin marks it. A proof of transfer is seen only by the admin and the
 * member who owns the payment.
 */
class PaymentPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role === Role::Admin;
    }

    /** One payment (the booking confirmation, H5): the admin, or the member whose swimmer it is for. */
    public function view(User $actor, Payment $payment): bool
    {
        return $actor->role === Role::Admin || $this->ownedBy($actor, $payment);
    }

    /** The member's receipt (H9): their own payment, once the admin marked it paid. */
    public function receipt(User $actor, Payment $payment): bool
    {
        return $this->ownedBy($actor, $payment) && $payment->status === PaymentStatus::Paid;
    }

    public function update(User $actor, Payment $payment): bool
    {
        return $actor->role === Role::Admin;
    }

    /** Mark as paid or reject a proof that is waiting for the admin's check. */
    public function verify(User $actor, Payment $payment): bool
    {
        return $actor->role === Role::Admin && $payment->status === PaymentStatus::PendingVerification;
    }

    public function viewProof(User $actor, Payment $payment): bool
    {
        if ($payment->proof_path === null) {
            return false;
        }

        return $actor->role === Role::Admin || $this->ownedBy($actor, $payment);
    }

    private function ownedBy(User $actor, Payment $payment): bool
    {
        return $actor->role === Role::Member && $payment->enrolment?->swimmer?->member?->user_id === $actor->id;
    }
}
