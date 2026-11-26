<?php

namespace App\Models;

use App\Enums\EnrolmentStatus;
use Database\Factories\EnrolmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A swimmer taking one package (a course of classes, paid once). Status and
 * completed_at are set by the enrolment and certificate services, never mass assigned.
 */
class Enrolment extends Model
{
    /** @use HasFactory<EnrolmentFactory> */
    use HasFactory;

    protected $fillable = ['swimmer_id', 'package_id'];

    protected function casts(): array
    {
        return [
            'status' => EnrolmentStatus::class,
            'completed_at' => 'datetime',
        ];
    }

    public function swimmer(): BelongsTo
    {
        return $this->belongsTo(Swimmer::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(SwimmerCertificate::class);
    }
}
