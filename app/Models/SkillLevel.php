<?php

namespace App\Models;

use Database\Factories\SkillLevelFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Swimming skill level (difficulty), such as Beginner. */
class SkillLevel extends Model
{
    /** @use HasFactory<SkillLevelFactory> */
    use HasFactory;

    protected $fillable = ['name', 'description'];

    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }
}
