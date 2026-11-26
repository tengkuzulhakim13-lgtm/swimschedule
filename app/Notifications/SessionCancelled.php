<?php

namespace App\Notifications;

use App\Models\ClassSession;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * In-app notification for a member whose swimmer(s) were booked on a class the admin
 * cancelled. Stored in the notifications table as {title, message}; the same text goes to
 * Telegram through the MessageSender (SessionCancellationService).
 */
class SessionCancelled extends Notification
{
    use Queueable;

    /** @param  list<string>  $swimmers  names of this member's swimmers booked on the session */
    public function __construct(private readonly ClassSession $session, private readonly array $swimmers) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array{title: string, message: string, class_session_id: int} */
    public function toArray(object $notifiable): array
    {
        return ['title' => 'Class cancelled', 'message' => $this->message(), 'class_session_id' => $this->session->id];
    }

    public function message(): string
    {
        $session = $this->session;

        return sprintf(
            'The %s class on %s, %s - %s at %s is cancelled. Booked: %s. The club will contact you about the booking.',
            $session->skillLevel->name,
            $session->session_date->format('D j M Y'),
            substr($session->start_time, 0, 5),
            substr($session->end_time, 0, 5),
            $session->pool->name,
            implode(', ', $this->swimmers),
        );
    }
}
