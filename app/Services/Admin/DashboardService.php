<?php

namespace App\Services\Admin;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Enums\InstructorStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserStatus;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Instructor;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Numbers and today's classes for the admin dashboard (F1, Figma 02). Weeks run Monday to
 * Sunday. "Pending payments" are the proofs waiting for the admin's check
 * (pending_verification); unpaid and pay-later payments are not counted.
 */
class DashboardService
{
    public function activeInstructors(): int
    {
        return Instructor::where('status', InstructorStatus::Active)
            ->whereHas('user', fn ($query) => $query->where('status', UserStatus::Active))
            ->count();
    }

    /** Sessions today that are not cancelled. */
    public function classesToday(): int
    {
        return ClassSession::whereDate('session_date', today())
            ->where('status', '!=', ClassSessionStatus::Cancelled)
            ->count();
    }

    /** Non-cancelled bookings of sessions in the current week (Monday to Sunday). */
    public function bookingsThisWeek(): int
    {
        [$start, $end] = $this->currentWeek();

        return Booking::where('status', '!=', BookingStatus::Cancelled)
            ->whereHas('classSession', fn ($query) => $query->whereDate('session_date', '>=', $start)->whereDate('session_date', '<=', $end))
            ->count();
    }

    /** @return array{count: int, amount: string} proofs waiting for the admin's check and their total in ringgit */
    public function pendingPayments(): array
    {
        $query = Payment::where('status', PaymentStatus::PendingVerification);

        return ['count' => (clone $query)->count(), 'amount' => number_format((float) $query->sum('amount'), 2)];
    }

    /** Today's sessions (also cancelled ones) by start time, with their non-cancelled booking count. */
    public function todaysClasses(): Collection
    {
        return ClassSession::whereDate('session_date', today())
            ->with(['instructor', 'pool', 'skillLevel'])
            ->withCount(['bookings' => fn ($query) => $query->where('status', '!=', BookingStatus::Cancelled)])
            ->orderBy('start_time')
            ->get();
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public function currentWeek(): array
    {
        return [today()->startOfWeek(Carbon::MONDAY), today()->endOfWeek(Carbon::SUNDAY)];
    }
}
