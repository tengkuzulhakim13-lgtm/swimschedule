<?php

namespace App\Models;

use App\Enums\OtpPurpose;
use Database\Factories\LoginOtpFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A one-time code for login or password reset: stored hashed, single use, valid
 * config('swimschedule.otp_expiry_seconds') seconds. Attempts and consumed_at are
 * changed only by the OTP service.
 */
class LoginOtp extends Model
{
    /** @use HasFactory<LoginOtpFactory> */
    use HasFactory;

    protected $fillable = ['purpose', 'code_hash', 'expires_at'];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return [
            'purpose' => OtpPurpose::class,
            'expires_at' => 'datetime',
            'attempts' => 'integer',
            'consumed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
