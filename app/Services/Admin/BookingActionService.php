<?php

namespace App\Services\Admin;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Exceptions\BookingMoveRefused;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Notifications\BookingCancelled;
use App\Services\MemberNotifier;
use App\Services\WaitlistService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Admin booking actions (F12): edit (status pending or confirmed, and the class it is on)
 * and cancel. Cancel keeps the row with status "cancelled", gives the freed seat to the waitlist
 * in the same transaction (K2) and tells the member; the admin may cancel at any time (the
 * one-day rule is for members only, K3).
 */
class BookingActionService
{
    public function __construct(private readonly BookingMover $mover, private readonly MemberNotifier $notifier, private readonly WaitlistService $waitlist) {}

    /**
     * @param  array{status: string, class_session_id: int}  $data
     *
     * @throws BookingMoveRefused
     */
    public function update(Booking $booking, array $data): void
    {
        DB::transaction(function () use ($booking, $data) {
            $this->mover->moveInto($booking, (int) $data['class_session_id']);
            $booking->status = BookingStatus::from($data['status']);
            $booking->save();
        });
    }

    public function cancel(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $booking->status = BookingStatus::Cancelled;
            $booking->save();
            $this->waitlist->fillFreedSeats($booking->classSession);
        });

        $booking->load(['swimmer.member.user', 'classSession.skillLevel']);
        $this->notifier->send($booking->swimmer->member->user, new BookingCancelled($booking));
    }

    /** Classes the booking can be moved to: its own, and scheduled ones of the same level from today on. */
    public function sessionChoices(Booking $booking): Collection
    {
        $level = $booking->classSession->skill_level_id;

        return ClassSession::with(['pool', 'instructor'])
            ->where(fn ($query) => $query->whereKey($booking->class_session_id)
                ->orWhere(fn ($query) => $query->where('skill_level_id', $level)
                    ->where('status', ClassSessionStatus::Scheduled)
                    ->whereDate('session_date', '>=', today())))
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->get();
    }
}
