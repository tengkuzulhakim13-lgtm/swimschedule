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
