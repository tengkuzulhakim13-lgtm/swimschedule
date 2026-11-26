<?php

namespace App\Services\Instructor;

use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use App\Models\ClassSession;
use Illuminate\Support\Facades\DB;

/**
 * Saves attendance for one session (G6): for each booking on it that is not cancelled,
 * Present / Absent (or not marked), the progress remark (on the booking) and the skill level
 * (on the swimmer). Booking ids that are not on this session are ignored.
 */
class AttendanceService
{
    /**
     * @param  array{attendance?: array<int, ?string>, remark?: array<int, ?string>, level?: array<int, ?int>}  $data
     * @return int how many bookings were saved
     */
    public function save(ClassSession $session, array $data): int
    {
        return DB::transaction(function () use ($session, $data) {
            $bookings = $session->bookings()->where('status', '!=', BookingStatus::Cancelled)->with('swimmer')->lockForUpdate()->get();

            foreach ($bookings as $booking) {
                $status = $data['attendance'][$booking->id] ?? null;
                $booking->forceFill([
                    'attendance_status' => $status ? AttendanceStatus::from($status) : null,
                    'progress_remark' => filled($data['remark'][$booking->id] ?? null) ? trim($data['remark'][$booking->id]) : null,
                ])->save();

                $level = $data['level'][$booking->id] ?? null;
                if ($level && (int) $level !== $booking->swimmer->skill_level_id) {
                    $booking->swimmer->forceFill(['skill_level_id' => (int) $level])->save();
                }
            }

            return $bookings->count();
        });
    }
}
