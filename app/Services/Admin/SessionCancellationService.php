<?php

namespace App\Services\Admin;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Notifications\SessionCancelled;
use App\Services\MemberNotifier;
use Illuminate\Support\Facades\DB;

/**
 * Cancels a class session (F9): the row stays with status "cancelled" and its bookings are
 * left as they are (booking actions come with F12). Each member with a swimmer booked on it
 * is told once, in the app and on Telegram when linked.
 */
class SessionCancellationService
{
    public function __construct(private readonly MemberNotifier $notifier) {}

    public function cancel(ClassSession $session): void
    {
        DB::transaction(function () use ($session) {
            $locked = ClassSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            $locked->status = ClassSessionStatus::Cancelled;
            $locked->save();
        });

        $session->refresh()->load(['skillLevel', 'pool']);
        $this->notifyBookedMembers($session);
    }

    private function notifyBookedMembers(ClassSession $session): void
    {
        $session->bookings()
            ->where('status', '!=', BookingStatus::Cancelled)
            ->with('swimmer.member.user')
            ->get()
            ->groupBy(fn (Booking $booking) => $booking->swimmer->member->user_id)
            ->each(fn ($bookings) => $this->notifier->send(
                $bookings->first()->swimmer->member->user,
                new SessionCancelled($session, $bookings->pluck('swimmer.full_name')->unique()->values()->all()),
            ));
    }
}
