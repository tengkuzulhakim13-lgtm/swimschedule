<?php

namespace App\Services\Admin;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Notifications\SessionCancelled;
use App\Services\Messaging\MessageSender;
use Illuminate\Support\Facades\DB;

/**
 * Cancels a class session (F9): the row stays with status "cancelled" and its bookings are
 * left as they are (booking actions come with F12). Each member with a swimmer booked on it
 * gets one in-app notification and, when Telegram is linked, one Telegram message.
 * Message text is never logged.
 */
class SessionCancellationService
{
    public function __construct(private readonly MessageSender $messages) {}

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
        $bookings = $session->bookings()
            ->where('status', '!=', BookingStatus::Cancelled)
            ->with('swimmer.member.user')
            ->get();

        $bookings->groupBy(fn (Booking $booking) => $booking->swimmer->member->user_id)
            ->each(function ($memberBookings) use ($session) {
                $user = $memberBookings->first()->swimmer->member->user;
                $notification = new SessionCancelled($session, $memberBookings->pluck('swimmer.full_name')->unique()->values()->all());

                $user->notify($notification);

                if (filled($user->telegram_chat_id)) {
                    $this->messages->send($user->telegram_chat_id, 'SwimSchedule: '.$notification->message());
                }
            });
    }
}
