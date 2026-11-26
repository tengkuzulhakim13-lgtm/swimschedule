<?php

namespace App\Services\Admin;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * The admin Payments page (F13). The four numbers:
 * - Received this month: payments with status paid and paid_at in this calendar month.
 * - Outstanding: every payment not paid yet (unpaid, pay later and waiting for check).
 * - Pay later: payments with status pay_later.
 * - Waiting for check: proofs uploaded (pending_verification), to mark paid or reject.
 * Amounts are sums of payments.amount (ringgit).
 */
class PaymentOverview
{
    public const PER_PAGE = 20;

    /** @return array<string, array{count: int, amount: string}> */
    public function stats(): array
    {
        $paidThisMonth = Payment::where('status', PaymentStatus::Paid)
            ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()]);

        return [
            'received' => $this->total($paidThisMonth),
            'outstanding' => $this->total(Payment::where('status', '!=', PaymentStatus::Paid)),
            'pay_later' => $this->total(Payment::where('status', PaymentStatus::PayLater)),
            'waiting' => $this->total(Payment::where('status', PaymentStatus::PendingVerification)),
        ];
    }

    /** @param  array{search?: ?string, status?: ?string}  $filters */
    public function search(array $filters): LengthAwarePaginator
    {
        return Payment::query()
            ->with(['enrolment.swimmer.member', 'enrolment.package'])
            ->when(filled($filters['status'] ?? null), fn (Builder $query) => $query->where('status', PaymentStatus::from($filters['status'])))
            ->when(filled($filters['search'] ?? null), fn (Builder $query) => $this->matching($query, trim($filters['search'])))
            ->orderByRaw('case when status = ? then 0 else 1 end', [PaymentStatus::PendingVerification->value])
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /** @return array{count: int, amount: string} */
    private function total(Builder $query): array
    {
        return ['count' => (clone $query)->count(), 'amount' => number_format((float) $query->sum('amount'), 2)];
    }

    /** A reference ("SS-000123") finds that payment; other text matches the swimmer's or the member's name. */
    private function matching(Builder $query, string $search): void
    {
        $id = Payment::idFromReference($search);
        $like = '%'.$search.'%';

        $query->where(fn (Builder $query) => $query
            ->when($id !== null, fn (Builder $query) => $query->whereKey($id))
            ->orWhereHas('enrolment.swimmer', fn (Builder $query) => $query->where('full_name', 'like', $like))
            ->orWhereHas('enrolment.swimmer.member', fn (Builder $query) => $query->where('full_name', 'like', $like)));
    }
}
