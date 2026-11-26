<?php

namespace App\Services\Admin;

use App\Exceptions\UserHasHistory;
use App\Models\ClassSession;
use App\Models\Swimmer;
use App\Models\SwimmerCertificate;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Deletes an instructor or member account (F4) following the delete rules: the profile,
 * login codes, Telegram link tokens and an instructor's certifications, availability and
 * leave go with it; anything that is history (class sessions, a swimmer's enrolments,
 * bookings, waitlist places or certificates, certificates the user issued) blocks the
 * delete, and the admin is told to deactivate the account instead.
 */
class UserDeletionService
{
    /** @throws UserHasHistory */
    public function delete(User $user): void
    {
        if ($this->hasHistory($user)) {
            throw new UserHasHistory;
        }

        try {
            DB::transaction(function () use ($user) {
                $user->notifications()->delete();
                $user->member?->swimmers()->delete();
                $user->delete();
            });
        } catch (QueryException) {
            throw new UserHasHistory; // a foreign key that restricts deletes still refers to the account
        }
    }

    public function hasHistory(User $user): bool
    {
        $instructorId = $user->instructor?->id;
        $memberId = $user->member?->id;

        return SwimmerCertificate::where('issued_by', $user->id)->exists()
            || ($instructorId !== null && ClassSession::where('instructor_id', $instructorId)->exists())
            || ($memberId !== null && Swimmer::where('member_id', $memberId)
                ->where(fn ($query) => $query->has('enrolments')->orHas('bookings')->orHas('waitlistEntries')->orHas('certificates'))
                ->exists());
    }
}
