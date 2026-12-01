<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// J5: day-before class reminders on Telegram. Hourly from 09:00 to 21:00 so a failed send, a
// newly linked account or a class booked today for tomorrow is picked up; nobody gets one twice.
Schedule::command('reminders:send')->hourly()->between('09:00', '21:00')->withoutOverlapping();

// J7: public holidays (this year and next) from the holidays API: once a year on 1 January, and on
// the 1st of every month to pick up moon-based dates as they are announced. A failed run keeps the rows.
Schedule::command('holidays:sync')->yearlyOn(1, 1, '02:00')->withoutOverlapping();
Schedule::command('holidays:sync')->monthlyOn(1, '03:00')->withoutOverlapping();
