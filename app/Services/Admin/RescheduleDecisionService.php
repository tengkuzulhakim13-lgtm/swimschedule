<?php

namespace App\Services\Admin;

use App\Enums\ClassSessionStatus;
use App\Enums\RescheduleStatus;
use App\Exceptions\BookingMoveRefused;
use App\Models\ClassSession;
use App\Models\RescheduleRequest;
use App\Notifications\RescheduleDecided;
use App\Services\MemberNotifier;
use Illuminate\Support\Facades\DB;

/**
 * Approves or rejects a reschedule request (F12). Approve moves the booking to the class of
 * the same level at the requested date and time, only if that class is scheduled and has a
 * free seat (checked under a row lock by BookingMover); otherwise it refuses and nothing
 * changes. The member is told either way.
 */
class RescheduleDecisionService
{
    public function __construct(private readonly BookingMover $mover, private readonly MemberNotifier $notifier) {}

    /** @throws BookingMoveRefused */
    public function approve(RescheduleRequest $request): void
    {
        DB::transaction(function () use ($request) {
            $booking = $request->booking()->with('classSession')->lockForUpdate()->firstOrFail();
            $this->mover->moveInto($booking, $this->targetSessionId($request, $booking->classSession));

            $request->status = RescheduleStatus::Approved;
            $request->save();
        });

        $this->tell($request, approved: true);
    }

    public function reject(RescheduleRequest $request): void
    {
        $request->status = RescheduleStatus::Rejected;
        $request->save();

        $this->tell($request, approved: false);
    }

    /**
     * The requested class: the exact one the member chose when it is stored; for older requests
     * the class of the same level at the requested date and start time (a scheduled one preferred).
     */
    private function targetSessionId(RescheduleRequest $request, ClassSession $current): int
    {
        if ($request->requested_session_id !== null) {
            return $request->requested_session_id;
        }

        $target = ClassSession::where('skill_level_id', $current->skill_level_id)
            ->whereDate('session_date', $request->requested_date)
            ->where('start_time', 'like', substr($request->requested_time, 0, 5).'%')
            ->orderByRaw('case when status = ? then 0 else 1 end', [ClassSessionStatus::Scheduled->value])
            ->first();

        return $target?->id ?? throw new BookingMoveRefused(__('There is no :level class on :date at :time, so the request cannot be approved.', [
            'level' => $current->skillLevel?->name ?? 'matching',
            'date' => $request->requested_date->format('D j M Y'),
            'time' => substr($request->requested_time, 0, 5),
        ]));
    }

    private function tell(RescheduleRequest $request, bool $approved): void
    {
        $request->load(['booking.swimmer.member.user', 'booking.classSession']);
        $this->notifier->send($request->booking->swimmer->member->user, new RescheduleDecided($request, $approved));
    }
}
