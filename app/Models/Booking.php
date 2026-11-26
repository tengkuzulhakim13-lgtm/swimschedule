<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use App\Enums\TestResult;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One swimmer in one class session, as part of an enrolment. Status, attendance and
 * test result are set by the booking and attendance services, never mass assigned.
 */
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    protected $fillable = ['swimmer_id', 'class_session_id', 'enrolment_id', 'progress_remark', 'booked_at'];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'attendance_status' => AttendanceStatus::class,
            'test_result' => TestResult::class,
            'booked_at' => 'datetime',
        ];
    }

    public function swimmer(): BelongsTo
    {
        return $this->belongsTo(Swimmer::class);
    }

    public function classSession(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class);
    }

    public function enrolment(): BelongsTo
    {
        return $this->belongsTo(Enrolment::class);
    }

    public function rescheduleRequests(): HasMany
    {
        return $this->hasMany(RescheduleRequest::class);
    }
}
