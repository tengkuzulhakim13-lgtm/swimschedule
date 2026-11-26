<?php

namespace App\Models;

use Database\Factories\AdminFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The single admin's profile (one row, created by the seeder). */
class Admin extends Model
{
    /** @use HasFactory<AdminFactory> */
    use HasFactory;

    protected $fillable = ['full_name'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
