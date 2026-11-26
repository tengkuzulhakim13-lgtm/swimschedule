<?php

namespace App\Models;

use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Member profile (the "User" role in the report); a member manages several swimmers. */
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory;

    protected $fillable = ['full_name', 'emergency_contact'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function swimmers(): HasMany
    {
        return $this->hasMany(Swimmer::class);
    }
}
