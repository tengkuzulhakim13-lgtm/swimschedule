<?php

namespace App\Models;

use App\Enums\RescheduleStatus;
use Database\Factories\RescheduleRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A member's request to move a booking to another date and time; status is set by the reschedule service. */
class RescheduleRequest extends Model
{
    /** @use HasFactory<RescheduleRequestFactory> */
    use HasFactory;

    protected $fillable = ['booking_id', 'requested_session_id', 'requested_date', 'requested_time'];

    protected function casts(): array
    {
        return [
            'requested_date' => 'date',
            'status' => RescheduleStatus::class,
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** The exact class the member chose (null on requests from before it was stored). */
    public function requestedSession(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class, 'requested_session_id');
    }
}
