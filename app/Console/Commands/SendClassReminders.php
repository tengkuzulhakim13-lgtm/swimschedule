<?php

namespace App\Console\Commands;

use App\Services\ClassReminderService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * php artisan reminders:send [--date=YYYY-MM-DD]: Telegram reminders for tomorrow's classes
 * (or the given date's). Safe to run again: nobody is reminded of the same class twice.
 * The scheduler runs it every hour from 09:00 to 21:00 (routes/console.php).
 */
class SendClassReminders extends Command
{
    protected $signature = 'reminders:send {--date= : Classes on this date (YYYY-MM-DD); default tomorrow}';

    protected $description = 'Send the day-before class reminders to linked members and instructors on Telegram';

    public function handle(ClassReminderService $reminders): int
    {
        $option = $this->option('date');

        if ($option !== null && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $option)) {
            $this->error('Use --date=YYYY-MM-DD.');

            return self::INVALID;
        }

        $date = $option !== null ? Carbon::parse($option) : now()->addDay();
        $counts = $reminders->sendFor($date);

        if ($counts === null) {
            $this->warn('Another reminder run is busy. Nothing sent.');

            return self::SUCCESS;
        }

        $this->info(sprintf('Reminders for %s: %d sent, %d skipped, %d failed.', $date->toDateString(), $counts['sent'], $counts['skipped'], $counts['failed']));

        return self::SUCCESS;
    }
}
