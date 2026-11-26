<?php

namespace App\Models;

use Database\Factories\PublicHolidayFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** A public holiday for the club's state (SGR), synced from the holidays API; pages read only this table. */
class PublicHoliday extends Model
{
    /** @use HasFactory<PublicHolidayFactory> */
    use HasFactory;

    protected $fillable = ['holiday_date', 'name', 'is_subject_to_change'];

    protected function casts(): array
    {
        return [
            'holiday_date' => 'date',
            'is_subject_to_change' => 'boolean',
        ];
    }
}
