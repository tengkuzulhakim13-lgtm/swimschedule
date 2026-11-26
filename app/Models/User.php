<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Observers\SingleAdminGuard;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Login account. "role" and "status" are not mass assignable: they are set
 * explicitly (one-admin rule; the admin approves registrations). SingleAdminGuard
 * refuses a second admin and any demotion, deactivation or deletion of the admin.
 */
#[ObservedBy(SingleAdminGuard::class)]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'username',
        'email',
        'password',
        'phone',
        'telegram_chat_id',
        'telegram_linked_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'telegram_linked_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'status' => UserStatus::class,
        ];
    }

    public function admin(): HasOne
    {
        return $this->hasOne(Admin::class);
    }

    public function instructor(): HasOne
    {
        return $this->hasOne(Instructor::class);
    }

    public function member(): HasOne
    {
        return $this->hasOne(Member::class);
    }

    /** The profile row for this account's role (admins, instructors or members). */
    public function roleProfile(): Admin|Instructor|Member|null
    {
        return match ($this->role) {
            Role::Admin => $this->admin,
            Role::Instructor => $this->instructor,
            Role::Member => $this->member,
            default => null,
        };
    }

    public function loginOtps(): HasMany
    {
        return $this->hasMany(LoginOtp::class);
    }

    public function telegramLinkTokens(): HasMany
    {
        return $this->hasMany(TelegramLinkToken::class);
    }
}
