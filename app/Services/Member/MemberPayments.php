<?php

namespace App\Services\Member;

use App\Enums\EnrolmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Swimmer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The Payments page (H9, Figma S7): only the payments of the signed-in member's own swimmers'
 * enrolments (one payment per package).
 * - Total paid: the sum of payments marked Paid (by the admin); caption: how many.
 * - Outstanding: the sum of payments not Paid (unpaid, pay later, waiting for the admin's check)
 *   of enrolments that are not cancelled, the same rule as the dashboard; caption: how many.
 * - Pay later: how many payments are Pay later (enrolments not cancelled); caption: their sum.
 * The history lists every own payment, newest first.
 */
class MemberPayments
{
    public function history(Member $member): Collection
    {
        return $this->own($member)->with(['enrolment.swimmer', 'enrolment.package'])->latest('id')->get();
    }

    /** @return array{paid: string, paidCount: int, outstanding: string, outstandingCount: int, payLater: int, payLaterSum: string} */
    public function totals(Member $member): array
    {
        $paid = $this->own($member)->where('status', PaymentStatus::Paid);
        $open = $this->own($member)->where('status', '!=', PaymentStatus::Paid)
            ->whereHas('enrolment', fn (Builder $query) => $query->where('status', '!=', EnrolmentStatus::Cancelled));
        $payLater = (clone $open)->where('status', PaymentStatus::PayLater);

        return [
            'paid' => $this->sum($paid),
            'paidCount' => $paid->count(),
            'outstanding' => $this->sum($open),
            'outstandingCount' => $open->count(),
            'payLater' => $payLater->count(),
            'payLaterSum' => $this->sum($payLater),
        ];
    }

    private function own(Member $member): Builder
    {
        return Payment::whereHas('enrolment', fn (Builder $query) => $query->whereIn('swimmer_id', Swimmer::where('member_id', $member->id)->select('id')));
    }

    private function sum(Builder $query): string
    {
        return number_format((float) (clone $query)->sum('amount'), 2, '.', '');
    }
}
