<?php

namespace App\Services\Admin;

use App\Enums\InstructorStatus;
use App\Enums\UserStatus;
use App\Models\User;
use App\Services\Messaging\MessageSender;
use Illuminate\Support\Facades\DB;

/**
 * Changes an instructor's or member's account status (F3, F4). An instructor's profile
 * status follows the account: active only while the account is active. A rejected
 * registration is stored as inactive (the status enum has no "rejected"), so the person
 * still cannot use the app. The person is told through Telegram when linked.
 */
class AccountStatusService
{
    public function __construct(private readonly MessageSender $messages) {}

    public function approve(User $user): void
    {
        $this->setStatus($user, UserStatus::Active);
        $this->tell($user, 'SwimSchedule: your account has been approved. You can now log in.');
    }

    public function reject(User $user): void
    {
        $this->setStatus($user, UserStatus::Inactive);
        $this->tell($user, 'SwimSchedule: your registration was not approved. Please contact the club if you think this is a mistake.');
    }

    public function deactivate(User $user): void
    {
        $this->setStatus($user, UserStatus::Inactive);
    }

    public function activate(User $user): void
    {
        $this->setStatus($user, UserStatus::Active);
    }

    private function setStatus(User $user, UserStatus $status): void
    {
        DB::transaction(function () use ($user, $status) {
            $user->status = $status;
            $user->save();

            $user->instructor?->forceFill([
                'status' => $status === UserStatus::Active ? InstructorStatus::Active : InstructorStatus::Inactive,
            ])->save();
        });
    }

    /** Only when Telegram is linked; the text is never logged (see MessageSender). */
    private function tell(User $user, string $text): void
    {
        if (filled($user->telegram_chat_id)) {
            $this->messages->send($user->telegram_chat_id, $text);
        }
    }
}
