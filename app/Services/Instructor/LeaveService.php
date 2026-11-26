<?php

namespace App\Services\Instructor;

use App\Enums\LeaveStatus;
use App\Models\Instructor;
use App\Models\LeaveRequest;
use Illuminate\Database\Eloquent\Collection;

/**
 * Leave requests (G7), always one instructor's own: the history (newest first), submitting a
 * request (always pending) and cancelling a pending one. Approval by the admin is not in this plan.
 */
class LeaveService
{
    public function history(Instructor $instructor): Collection
    {
        return $instructor->leaveRequests()->orderByDesc('start_date')->orderByDesc('id')->get();
    }

    /** @param  array{start_date: string, end_date: string, reason?: ?string}  $data */
    public function submit(Instructor $instructor, array $data): LeaveRequest
    {
        $leave = $instructor->leaveRequests()->make($data);
        $leave->status = LeaveStatus::Pending;
        $leave->save();

        return $leave;
    }

    public function cancel(LeaveRequest $leave): void
    {
        $leave->status = LeaveStatus::Cancelled;
        $leave->save();
    }

    /** "19 - 20 Nov", "30 Nov - 2 Dec" or "12 Oct" for one day. */
    public static function dates(LeaveRequest $leave): string
    {
        [$start, $end] = [$leave->start_date, $leave->end_date];

        return match (true) {
            $start->isSameDay($end) => $start->format('j M Y'),
            $start->isSameMonth($end) => $start->format('j').' - '.$end->format('j M Y'),
            default => $start->format('j M').' - '.$end->format('j M Y'),
        };
    }
}
