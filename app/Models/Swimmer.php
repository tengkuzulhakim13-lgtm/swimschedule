<?php

namespace App\Models;

use Database\Factories\SwimmerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A swimmer profile owned by a member account; every query is scoped by member_id. */
class Swimmer extends Model
{
    /** @use HasFactory<SwimmerFactory> */
    use HasFactory;

    protected $fillable = ['skill_level_id', 'full_name', 'date_of_birth'];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function skillLevel(): BelongsTo
    {
        return $this->belongsTo(SkillLevel::class);
    }

    public function enrolments(): HasMany
    {
        return $this->hasMany(Enrolment::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function waitlistEntries(): HasMany
    {
        return $this->hasMany(WaitlistEntry::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(SwimmerCertificate::class);
    }
}
